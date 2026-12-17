<?php
namespace App\Http\Requests;
use App\Models\User;
use App\Support\FarmerRegistration;
use Illuminate\Foundation\Http\FormRequest;
class FarmerApplicationRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->hasRole(User::ROLE_FARMER) && $this->user()->isActive(); }
    public function rules(): array { return FarmerRegistration::rules($this->input('farm.state_region'), $this->user()?->getKey()); }
}
