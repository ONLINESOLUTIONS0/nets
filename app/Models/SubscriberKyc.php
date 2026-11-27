<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubscriberKyc extends Model
{
    protected $fillable = [
        'subscriber_id', 'caf_number', 'dob', 'gender', 'nationality', 'alternate_mobile', 'occupation', 'company_name',
        'landmark', 'village_city', 'pin_code', 'gps_coordinates', 'permanent_address_same',
        'perm_house_no', 'perm_street', 'perm_city', 'perm_district', 'perm_state', 'perm_pin_code',
        'identity_proof_type', 'identity_proof_number', 'identity_proof_front', 'identity_proof_back',
        'address_proof_type', 'address_proof_number', 'address_proof_document',
        'customer_photo', 'customer_signature', 'technician_signature',
        'billing_name', 'gst_number', 'billing_address', 'billing_cycle', 'security_deposit', 'installation_charges',
        'emergency_contact_name', 'emergency_contact_relationship', 'emergency_contact_mobile',
        'agreed_terms', 'consent_verification', 'consent_notifications'
    ];

    public function subscriber()
    {
        return $this->belongsTo(Subscriber::class);
    }
}
