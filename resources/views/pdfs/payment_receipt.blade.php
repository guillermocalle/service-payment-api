<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Comprobante de Pago Mensual</title>
    <style>
        @page { margin: 0; }
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            margin: 0;
            padding: 10px;
        }
        .receipt {
            width: 100%;
            padding: 10px;
            box-sizing: border-box;
        }
        h2, h4 {
            text-align: center;
            margin: 5px 0;
        }
        .section { margin-bottom: 10px; }
        .label { font-weight: bold; }
        .divider {
            height: 1px;
            background-color: #ccc;
            margin: 10px 0;
        }
        .text-center { text-align: center; }
    </style>
</head>
<body>
<div class="receipt">
    <h2>{{ __('Monthly Payment Receipt') }}</h2>

    <div class="section">
        <div><span class="label">{{ __('Company') }}:</span> {{ $company->name }}</div>
        <div><span class="label">{{ __('Phone') }}:</span> {{ $company->phone }}</div>
        <div><span class="label">{{ __('Address') }}:</span> {{ $company->address }}</div>
    </div>

    <div class="section">
        <div><span class="label">{{ __('Full Name') }}:</span> {{ $customer->full_name }}</div>
        <div><span class="label">{{ __('Service') }}:</span> {{ $service->name }}</div>
        <div><span class="label">{{ __('Total Amount') }}:</span> {{ $service->coin->name }} {{ number_format($paymentMonth->amount, 2) }}</div>
    </div>

    <div class="section">
        <div><span class="label">{{ __('Payment Period') }}:</span> {{ $paymentMonth->paymentPeriod->month }} - {{ $paymentMonth->paymentPeriod->year }}</div>
    </div>

</div>
</body>
</html>
