<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $payslip->payslip_number }} Payroll Slip</title>
</head>
<body>
    @include('payroll.payslips.partials.professional-slip', ['isPdf' => true])
</body>
</html>
