<?php
namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PowerPlant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PowerPlantController extends Controller
{
    /**
     * GET /api/v1/power-plants
     * คืนรายการโรงไฟฟ้า (Power Plant) ทั้งหมด
     */
    public function index(): JsonResponse
    {
        $powerPlants = PowerPlant::all();

        return response()->json([
            'message' => 'เรียกดูรายการโรงไฟฟ้าสำเร็จ',
            'data'    => $powerPlants,
        ]);
    }

    /**
     * GET /api/v1/power-plants/{id}
     * คืนข้อมูลโรงไฟฟ้า (Power Plant) ตาม ID
     */
    public function show($id): JsonResponse
    {
        $powerPlant = PowerPlant::find($id);

        if (!$powerPlant) {
            return response()->json([
                'message' => 'ไม่พบโรงไฟฟ้าที่ระบุ',
            ], 404);
        }

        return response()->json([
            'message' => 'เรียกดูข้อมูลโรงไฟฟ้าสำเร็จ',
            'data'    => $powerPlant,
        ]);
    }

    /**
     * POST /api/v1/power-plants
     * สร้างโรงไฟฟ้า (Power Plant) ใหม่
     */
    public function store(Request $request): JsonResponse
    {
        $validatedData = $request->validate([
            'name'     => 'required|string|max:255|min:3',
            'code'     => 'required|string|max:50|min:2',
            'type'     => 'required|string|max:50|min:2',
            'capacity_mw' => 'required|numeric|min:0',
            'province' => 'required|string|max:100|min:2',
        ]);

        $powerPlant = PowerPlant::create($validatedData);

        return response()->json([
            'message' => 'สร้างโรงไฟฟ้าใหม่สำเร็จ',
            'data'    => $powerPlant,
        ], 201);
    }

}