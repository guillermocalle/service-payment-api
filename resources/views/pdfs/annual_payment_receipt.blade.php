<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Comprobante de Pago Anual</title>
    <style>
        @page {
            margin: 0;
        }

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

        .title {
            margin-right: 15px;

        }

        .section {
            margin-bottom: 10px;
        }

        .label {
            font-weight: bold;
        }

        .divider {
            height: 1px;
            background-color: #ccc;
            margin: 10px 0;
        }

        .text-center {
            text-align: center;
        }

        ul {
            padding-left: 15px;
            margin: 5px 0 0 0;
        }

        li {
            margin: 2px 0;
        }
    </style>
</head>
<body>
<div class="receipt">
    <h2 class="title">{{ __('Annual Payment Receipt') }}</h2>

    <div class="section">
        <div><span class="label">{{ __('Company') }}:</span> {{ $company->name }}</div>
        <div><span class="label">{{ __('Contact') }}:</span> {{ $company->phone }}</div>
        <div><span class="label">{{ __('Address') }}:</span> {{ $company->address }}</div>
    </div>

    <div class="section">
        <div><span class="label">{{ __('Full Name') }}:</span> {{ $customer->full_name }}</div>
        <div><span class="label">{{ __('Service') }}:</span> {{ $service->name }}</div>
        <div><span class="label">{{ __('Monthly Amount') }}:</span> {{ number_format($monthlyAmount, 2) }} {{ $service->coin->name }}</div>
        <div><span class="label">{{ __('Number of Months') }}:</span> {{ $monthsCount }}</div>
        <div><span class="label">{{ __('Total Amount') }}:</span> {{ $service->coin->name }} {{ number_format($totalAmount, 2) }}</div>
    </div>

    <div class="section">
        <div class="section">
            <div><span class="label">{{ __('Start Date') }}:</span> {{ $startDate->month }}-{{ $startDate->year }}</div>
            <div><span class="label">{{ __('End Date') }}:</span> {{ $endDate->month }}-{{ $endDate->year }}</div>
        </div>

    </div>

</div>
</body>
</html>
