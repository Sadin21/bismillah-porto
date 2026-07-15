<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\PortfolioService;
use App\Helpers\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class PortfolioController extends Controller
{
    protected PortfolioService $portfolioService;

    public function __construct(PortfolioService $portfolioService)
    {
        $this->portfolioService = $portfolioService;
    }

    /**
     * Get about information.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function about(): JsonResponse
    {
        Log::info('Fetching about information');
        $data = $this->portfolioService->getAbout();
        return ApiResponse::success($data, 'About information retrieved successfully');
    }

    /**
     * Get projects list.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function projects(): JsonResponse
    {
        Log::info('Fetching projects list');
        $data = $this->portfolioService->getProjects();
        return ApiResponse::collection($data, 'Projects retrieved successfully');
    }

    /**
     * Get skills list.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function skills(): JsonResponse
    {
        Log::info('Fetching skills list');
        $data = $this->portfolioService->getSkills();
        return ApiResponse::success($data, 'Skills retrieved successfully');
    }

    /**
     * Get experience list.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function experience(): JsonResponse
    {
        Log::info('Fetching experience list');
        $data = $this->portfolioService->getExperience();
        return ApiResponse::collection($data, 'Experience retrieved successfully');
    }
}
