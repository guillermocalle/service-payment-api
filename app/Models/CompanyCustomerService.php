<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanyCustomerService extends Model
{
    protected $table = 'company_customer_service';

    protected $fillable = [
        'company_customer_id',
        'service_id',
    ];

    public function companyCustomer()
    {
        return $this->belongsTo(CompanyCustomer::class);
    }

    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    public function paymentMonths()
    {
        return $this->belongsToMany(PaymentMonth::class, 'company_customer_service_payment_month')->withTimestamps();
    }


}
