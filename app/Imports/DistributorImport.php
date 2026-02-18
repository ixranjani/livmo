<?php

namespace App\Imports;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithStartRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Validators\Failure;
use Illuminate\Support\Facades\Log;

class DistributorImport implements ToModel, WithStartRow, WithValidation, SkipsOnFailure
{
    private $rowCount = 0;
    private $updatedCount = 0;
    private $createdCount = 0;

    public function startRow(): int
    {
        return 2; // Skip header row
    }

    public function model(array $row)
    {
        $this->rowCount++;

        // Expected columns: Code, Name, Address, Mobile, Email
        $code = trim($row[0] ?? '');
        $name = trim($row[1] ?? '');
        $address = trim($row[2] ?? '');
        $mobile = trim($row[3] ?? '');
        $email = trim($row[4] ?? '');

        // Skip empty rows
        if (empty($code) || empty($name)) {
            return null;
        }

        // Check if distributor exists
        $distributor = User::where('username', $code)->first();

        if ($distributor) {
            // Update existing distributor
            $distributor->name = $name;
            $distributor->address = $address;
            $distributor->mobile_number = $mobile;
            $distributor->email = $email;
            $distributor->save();

            $this->updatedCount++;

            Log::info('DistributorImport: Updated distributor', [
                'code' => $code,
                'name' => $name
            ]);
        } else {
            // Create new distributor
            $plain_password = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            $distributor = User::create([
                'username' => $code,
                'name' => $name,
                'address' => $address,
                'mobile_number' => $mobile,
                'email' => $email,
                'password' => Hash::make($plain_password),
                'plain_password' => $plain_password,
                'type' => 'distributor',
                'created_by' => Auth::id(),
                'created_at' => now(),
            ]);

            $this->createdCount++;

            Log::info('DistributorImport: Created new distributor', [
                'code' => $code,
                'name' => $name
            ]);
        }

        return $distributor;
    }

    public function rules(): array
    {
        return [
            '0' => 'required', // Code
            '1' => 'required', // Name
            '3' => 'nullable', // Mobile
            '4' => 'nullable|email', // Email
        ];
    }

    public function onFailure(Failure ...$failures)
    {
        foreach ($failures as $failure) {
            Log::error('DistributorImport: Row validation failed', [
                'row' => $failure->row(),
                'attribute' => $failure->attribute(),
                'errors' => $failure->errors()
            ]);
        }
    }

    public function getRowCount()
    {
        return $this->rowCount;
    }

    public function getUpdatedCount()
    {
        return $this->updatedCount;
    }

    public function getCreatedCount()
    {
        return $this->createdCount;
    }
}
