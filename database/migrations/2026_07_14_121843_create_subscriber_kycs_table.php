<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('subscriber_kycs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscriber_id')->nullable()->constrained()->onDelete('cascade');
            $table->string('caf_number')->nullable();
            
            $table->date('dob')->nullable();
            $table->string('gender')->nullable();
            $table->string('nationality')->nullable();
            $table->string('alternate_mobile')->nullable();
            $table->string('occupation')->nullable();
            $table->string('company_name')->nullable();
            
            $table->string('landmark')->nullable();
            $table->string('village_city')->nullable();
            $table->string('pin_code')->nullable();
            $table->string('gps_coordinates')->nullable();
            
            $table->boolean('permanent_address_same')->default(true);
            $table->string('perm_house_no')->nullable();
            $table->string('perm_street')->nullable();
            $table->string('perm_city')->nullable();
            $table->string('perm_district')->nullable();
            $table->string('perm_state')->nullable();
            $table->string('perm_pin_code')->nullable();
            
            $table->string('identity_proof_type')->nullable();
            $table->string('identity_proof_number')->nullable();
            $table->string('identity_proof_front')->nullable(); 
            $table->string('identity_proof_back')->nullable(); 
            
            $table->string('address_proof_type')->nullable();
            $table->string('address_proof_number')->nullable();
            $table->string('address_proof_document')->nullable(); 
            
            $table->string('customer_photo')->nullable(); 
            $table->text('customer_signature')->nullable(); 
            $table->text('technician_signature')->nullable(); 
            
            $table->string('billing_name')->nullable();
            $table->string('gst_number')->nullable();
            $table->text('billing_address')->nullable();
            $table->string('billing_cycle')->nullable();
            $table->decimal('security_deposit', 10, 2)->default(0);
            $table->decimal('installation_charges', 10, 2)->default(0);
            
            $table->string('emergency_contact_name')->nullable();
            $table->string('emergency_contact_relationship')->nullable();
            $table->string('emergency_contact_mobile')->nullable();
            
            $table->boolean('agreed_terms')->default(false);
            $table->boolean('consent_verification')->default(false);
            $table->boolean('consent_notifications')->default(false);
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscriber_kycs');
    }
};
