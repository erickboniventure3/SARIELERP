<?php

namespace Database\Seeders;

use App\Models\HRM\Employee;
use App\Models\Organization;
use App\Models\Project;
use App\Models\ProjectDonor;
use Illuminate\Database\Seeder;

class ProjectModuleSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [
            [
                'code' => 'PRJ-001',
                'name' => 'Community Outreach Project',
                'donor' => 'European Union',
                'status' => 'Active',
                'start_date' => '2026-01-01',
                'end_date' => '2026-12-31',
                'budget' => 185000000,
                'spent' => 96250000,
                'progress' => 58,
                'portfolio' => 'Governance and community resilience',
                'commitment' => 185000000,
                'budget_lines' => [
                    ['line' => 'Field facilitation', 'budget' => 72000000, 'committed' => 9500000, 'spent' => 38600000],
                    ['line' => 'Community meetings', 'budget' => 41000000, 'committed' => 6200000, 'spent' => 22400000],
                ],
                'work_plans' => [
                    ['period' => 'Q2 2026', 'milestone' => 'Complete household registration in 12 wards', 'owner' => 'Field Coordinator', 'status' => 'In Progress', 'progress' => 68],
                ],
                'activities' => [
                    ['code' => 'ACT-001', 'name' => 'Household registration', 'budget_line' => 'Field facilitation', 'location' => 'Ilala'],
                    ['code' => 'ACT-002', 'name' => 'Youth club facilitation', 'budget_line' => 'Community meetings', 'location' => 'Dar es Salaam'],
                    ['code' => 'ACT-003', 'name' => 'Ward stakeholder meeting', 'budget_line' => 'Community meetings', 'location' => 'Ilala'],
                ],
            ],
            [
                'code' => 'PRJ-002',
                'name' => 'Girls Education Project',
                'donor' => 'UNICEF',
                'status' => 'Active',
                'start_date' => '2026-02-01',
                'end_date' => '2027-01-31',
                'budget' => 245000000,
                'spent' => 118700000,
                'progress' => 44,
                'portfolio' => 'Education and child protection',
                'commitment' => 245000000,
                'budget_lines' => [
                    ['line' => 'School club activities', 'budget' => 90000000, 'committed' => 14800000, 'spent' => 38400000],
                    ['line' => 'Field monitoring', 'budget' => 42000000, 'committed' => 5200000, 'spent' => 18100000],
                ],
                'work_plans' => [
                    ['period' => 'Q2 2026', 'milestone' => 'Train school club mentors', 'owner' => 'Education Officer', 'status' => 'On Track', 'progress' => 54],
                ],
                'activities' => [
                    ['code' => 'ACT-004', 'name' => 'Donor reporting', 'budget_line' => 'Program management', 'location' => 'Head office'],
                    ['code' => 'ACT-005', 'name' => 'School club mentor training', 'budget_line' => 'School club activities', 'location' => 'Kibaha'],
                    ['code' => 'ACT-006', 'name' => 'School monitoring visit', 'budget_line' => 'Field monitoring', 'location' => 'Pwani'],
                ],
            ],
            [
                'code' => 'PRJ-003',
                'name' => 'Health Systems Project',
                'donor' => 'Global Fund',
                'status' => 'Active',
                'start_date' => '2026-03-15',
                'end_date' => '2026-11-30',
                'budget' => 132000000,
                'spent' => 69300000,
                'progress' => 61,
                'portfolio' => 'Health systems strengthening',
                'commitment' => 132000000,
                'budget_lines' => [
                    ['line' => 'Training and mentorship', 'budget' => 56000000, 'committed' => 7300000, 'spent' => 29100000],
                    ['line' => 'M&E data quality', 'budget' => 26000000, 'committed' => 2800000, 'spent' => 12200000],
                ],
                'work_plans' => [
                    ['period' => 'Q3 2026', 'milestone' => 'District data quality assessment', 'owner' => 'M&E Lead', 'status' => 'Planned', 'progress' => 18],
                ],
                'activities' => [
                    ['code' => 'ACT-007', 'name' => 'Baseline data cleaning', 'budget_line' => 'M&E data quality', 'location' => 'Dodoma'],
                    ['code' => 'ACT-008', 'name' => 'Indicator review meeting', 'budget_line' => 'Training and mentorship', 'location' => 'Dodoma'],
                    ['code' => 'ACT-009', 'name' => 'Facility mentorship visit', 'budget_line' => 'Training and mentorship', 'location' => 'Morogoro'],
                ],
            ],
            [
                'code' => 'PRJ-004',
                'name' => 'Institutional Capacity Support',
                'donor' => 'Core Funds',
                'status' => 'Planning',
                'start_date' => '2026-07-01',
                'end_date' => '2027-06-30',
                'budget' => 88000000,
                'spent' => 5200000,
                'progress' => 12,
                'portfolio' => 'Institutional support',
                'commitment' => 88000000,
                'budget_lines' => [
                    ['line' => 'Systems strengthening', 'budget' => 38000000, 'committed' => 2000000, 'spent' => 5200000],
                    ['line' => 'Staff capacity building', 'budget' => 24000000, 'committed' => 0, 'spent' => 0],
                ],
                'work_plans' => [
                    ['period' => 'Q3 2026', 'milestone' => 'Roll out grant compliance checklist', 'owner' => 'Operations Manager', 'status' => 'Planning', 'progress' => 10],
                ],
                'activities' => [
                    ['code' => 'ACT-010', 'name' => 'Grant compliance checklist rollout', 'budget_line' => 'Systems strengthening', 'location' => 'Head office'],
                    ['code' => 'ACT-011', 'name' => 'Finance policy refresher', 'budget_line' => 'Staff capacity building', 'location' => 'Head office'],
                ],
            ],
        ];

        Organization::query()->each(function (Organization $organization) use ($catalog): void {
            $managers = Employee::query()
                ->where('organization_id', $organization->id)
                ->where('employment_status', 'Active')
                ->orderBy('id')
                ->pluck('id')
                ->values();

            foreach ($catalog as $index => $projectData) {
                $activities = $projectData['activities'];
                $budgetLines = $projectData['budget_lines'];
                $workPlans = $projectData['work_plans'];
                $portfolio = $projectData['portfolio'];
                $commitment = $projectData['commitment'];
                unset($projectData['budget_lines'], $projectData['work_plans'], $projectData['portfolio'], $projectData['commitment']);
                unset($projectData['activities']);

                ProjectDonor::updateOrCreate(
                    ['organization_id' => $organization->id, 'name' => $projectData['donor']],
                    [
                        'organization_id' => $organization->id,
                        'portfolio' => $portfolio,
                        'commitment' => $commitment,
                        'status' => $projectData['status'],
                    ]
                );

                $project = Project::updateOrCreate(
                    ['organization_id' => $organization->id, 'code' => $projectData['code']],
                    $projectData + [
                        'organization_id' => $organization->id,
                        'manager_employee_id' => $managers->get($index % max($managers->count(), 1)),
                    ]
                );

                foreach ($activities as $activity) {
                    $project->activities()->updateOrCreate(
                        ['organization_id' => $organization->id, 'name' => $activity['name']],
                        $activity + [
                            'organization_id' => $organization->id,
                            'status' => 'Active',
                        ]
                    );
                }

                foreach ($budgetLines as $budgetLine) {
                    $project->budgetLines()->updateOrCreate(
                        ['organization_id' => $organization->id, 'line' => $budgetLine['line']],
                        $budgetLine + ['organization_id' => $organization->id]
                    );
                }

                foreach ($workPlans as $workPlan) {
                    $project->workPlans()->updateOrCreate(
                        [
                            'organization_id' => $organization->id,
                            'period' => $workPlan['period'],
                            'milestone' => $workPlan['milestone'],
                        ],
                        $workPlan + ['organization_id' => $organization->id]
                    );
                }
            }
        });
    }
}
