<?php

namespace App\Http\Controllers\HRM;

use App\Http\Controllers\Api\HRM\Concerns\ResolvesOrganization;
use App\Http\Controllers\Controller;
use App\Models\HRM\Employee;
use App\Models\HRM\EmployeeDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeDocumentPageController extends Controller
{
    use ResolvesOrganization;

    public function index(Request $request): View
    {
        $organizationId = $this->organizationId($request);
        $employeeId = $request->integer('employee_id');
        $documentType = $request->string('document_type')->toString();

        $documents = EmployeeDocument::query()
            ->forOrganization($organizationId)
            ->with('employee.department')
            ->when($employeeId > 0, fn ($query) => $query->where('employee_id', $employeeId))
            ->when($documentType !== '', fn ($query) => $query->where('document_type', $documentType))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('hrm.documents.index', [
            'documents' => $documents,
            'employees' => Employee::query()
                ->forOrganization($organizationId)
                ->orderBy('full_name')
                ->get(['id', 'employee_code', 'full_name']),
            'documentTypes' => $this->documentTypes(),
            'selectedEmployeeId' => $employeeId,
            'selectedDocumentType' => $documentType,
            'summary' => [
                'total' => EmployeeDocument::forOrganization($organizationId)->count(),
                'expiring_soon' => EmployeeDocument::query()
                    ->forOrganization($organizationId)
                    ->whereNotNull('expires_at')
                    ->whereBetween('expires_at', [now()->toDateString(), now()->addDays(60)->toDateString()])
                    ->count(),
                'expired' => EmployeeDocument::query()
                    ->forOrganization($organizationId)
                    ->whereNotNull('expires_at')
                    ->whereDate('expires_at', '<', now()->toDateString())
                    ->count(),
                'employees_with_docs' => EmployeeDocument::query()
                    ->forOrganization($organizationId)
                    ->distinct('employee_id')
                    ->count('employee_id'),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $organizationId = $this->organizationId($request);

        $validated = $request->validate([
            'employee_id' => [
                'required',
                Rule::exists('employees', 'id')->where('organization_id', $organizationId),
            ],
            'document_type' => ['required', Rule::in($this->documentTypes())],
            'title' => ['required', 'string', 'max:255'],
            'expires_at' => ['nullable', 'date'],
            'document_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
        ]);

        $file = $request->file('document_file');
        $path = $file->store("employee-documents/{$validated['employee_id']}", 'local');

        EmployeeDocument::create([
            'organization_id' => $organizationId,
            'employee_id' => (int) $validated['employee_id'],
            'document_type' => $validated['document_type'],
            'title' => $validated['title'],
            'file_path' => $path,
            'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
            'file_size' => $file->getSize() ?: 0,
            'expires_at' => $validated['expires_at'] ?? null,
            'uploaded_by' => auth()->id() ?? 0,
        ]);

        return redirect()
            ->route('hrm.documents.index')
            ->with('success', 'Employee document uploaded successfully.');
    }

    public function download(Request $request, EmployeeDocument $document): StreamedResponse
    {
        abort_unless($document->organization_id === $this->organizationId($request), 404);
        abort_unless($this->documentExists($document->file_path), 404);

        return Storage::disk($this->documentDisk($document->file_path))->download($document->file_path, $document->title);
    }

    public function destroy(Request $request, EmployeeDocument $document): RedirectResponse
    {
        abort_unless($document->organization_id === $this->organizationId($request), 404);

        Storage::disk($this->documentDisk($document->file_path))->delete($document->file_path);
        $document->delete();

        return redirect()
            ->route('hrm.documents.index')
            ->with('success', 'Employee document deleted successfully.');
    }

    private function documentTypes(): array
    {
        return [
            'ID / Passport',
            'CV',
            'Certificate',
            'Appointment Letter',
            'Signed Policy',
            'Work Permit',
            'NSSF / Insurance',
            'Other',
        ];
    }

    private function documentExists(string $path): bool
    {
        return Storage::disk('local')->exists($path) || Storage::disk('public')->exists($path);
    }

    private function documentDisk(string $path): string
    {
        return Storage::disk('local')->exists($path) ? 'local' : 'public';
    }
}
