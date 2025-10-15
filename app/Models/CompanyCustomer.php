<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanyCustomer extends Model
{
    protected $table = 'company_customer';

    protected $fillable = [
        'company_id',
        'customer_id',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function services()
    {
        return $this->hasMany(CompanyCustomerService::class);
    }

}
