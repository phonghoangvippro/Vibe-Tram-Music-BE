<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function plans()
    {
        return response()->json(['data' => [
            ['id' => 'student', 'name' => 'Sinh viên', 'price_vnd' => 29000, 'features' => ['1 tài khoản Premium', 'Âm thanh chất lượng cao', 'Không quảng cáo']],
            ['id' => 'individual', 'name' => 'Cá nhân', 'price_vnd' => 59000, 'features' => ['Phát trên mọi thiết bị', 'Bỏ qua không giới hạn']],
            ['id' => 'family', 'name' => 'Gia đình', 'price_vnd' => 99000, 'features' => ['6 hồ sơ riêng biệt', 'Kiểm soát trẻ em', 'Family Mix']],
        ]]);
    }

    public function subscribe(Request $request)
    {
        $data = $request->validate(['plan' => ['required', 'in:student,individual,family']]);
        $subscription = $request->user()->subscriptions()->create(['plan' => $data['plan'], 'status' => 'pending', 'starts_at' => now()]);
        return response()->json(['message' => 'Đã tạo yêu cầu. Cần tích hợp cổng thanh toán để kích hoạt.', 'subscription' => $subscription], 202);
    }
}
