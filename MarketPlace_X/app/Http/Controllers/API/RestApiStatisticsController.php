<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Requests\StatisticsRequest;

class RestApiStatisticsController extends Controller
{
    private $tradePercentage = 0.10;
    
    public function getOrderStatistics(StatisticsRequest $request)
    {
        $data = $request->validated();
    
         $sellerId = $data['seller_id'] ?? null;

        // Query for the number of orders (daily statistics)
        $query = DB::table('orders_seller')
            ->selectRaw("
                TO_CHAR(created_at, 'YYYY-MM-DD') as day,
                COUNT(*) as daily_orders
            ")
            ->whereNotIn('status_order', [
                'Oczekuje na płatność', 'Płatność za pobraniem', 'Płatność anulowana',
                'Zamówienie opłacone','Oczekuje na potwierdzenie', 'Zamówienie anulowane', 
                'W trakcie częściowej realizacji', 'W trakcie realizacji'
            ])
            ->groupBy('day')->orderBy('day', 'asc');

        if ($sellerId) {
            $query->where('seller_id', $sellerId);
        }

        $dailyStats = $query->get();


        // Weekly statistics
        $weeklyStats = DB::table('orders_seller')
            ->selectRaw("
                TO_CHAR(created_at, 'IYYY-IW') as week,
                COUNT(*) as weekly_orders,
                MIN(created_at) as week_start,
                MAX(created_at) as week_end
            ")
            ->whereNotIn('status_order', [
                'Oczekuje na płatność', 'Płatność za pobraniem', 'Płatność anulowana',
                'Zamówienie opłacone', 'Oczekuje na potwierdzenie', 'Zamówienie anulowane', 
                'W trakcie częściowej realizacji', 'W trakcie realizacji'
            ])
            ->when($sellerId, function ($query, $sellerId) {
                return $query->where('seller_id', $sellerId);
            })
            ->groupBy('week')->orderBy('week', 'asc') ->get();


        // Monthly statistics
        $monthlyStats = DB::table('orders_seller')
            ->selectRaw("
                TO_CHAR(created_at, 'YYYY-MM') as month,
                COUNT(*) as monthly_orders
            ")
            ->whereNotIn('status_order', [
                'Oczekuje na płatność', 'Płatność za pobraniem', 'Płatność anulowana',
                'Zamówienie opłacone','Oczekuje na potwierdzenie', 'Zamówienie anulowane', 
                'W trakcie częściowej realizacji', 'W trakcie realizacji'
            ])
            ->when($sellerId, function ($query, $sellerId) {
                return $query->where('seller_id', $sellerId);
            })
            ->groupBy('month')->orderBy('month', 'asc')->get();


        // Yearly statistics
        $yearlyStats = DB::table('orders_seller')
            ->selectRaw("
                TO_CHAR(created_at, 'YYYY') as year,
                COUNT(*) as yearly_orders
            ")
            ->whereNotIn('status_order', [
                'Oczekuje na płatność', 'Płatność za pobraniem', 'Płatność anulowana',
                'Zamówienie opłacone','Oczekuje na potwierdzenie', 'Zamówienie anulowane', 
                'W trakcie częściowej realizacji', 'W trakcie realizacji'
            ])
            ->when($sellerId, function ($query, $sellerId) {
                return $query->where('seller_id', $sellerId);
            })
            ->groupBy('year')
            ->orderBy('year', 'asc')
            ->get();

        return response()->json([
            'daily' => $dailyStats,
            'weekly' => $weeklyStats,
            'monthly' => $monthlyStats,
            'yearly' => $yearlyStats,
        ]);
    }
    
    
    
    // Revenue statistics
    public function getRevenueStatistics(StatisticsRequest $request)
    {
        $data = $request->validated();
        
        $sellerId = $data['seller_id'] ?? null;

        $tradePercentage = $this->tradePercentage;


        // Daily revenue
            $dailyRevenue = DB::table('orders_seller')
            ->selectRaw("
                TO_CHAR(created_at, 'YYYY-MM-DD') as day,
                SUM(total * (1 - CAST(? AS DECIMAL))) as daily_revenue
            ", [$tradePercentage])
            ->whereNotIn('status_order', [
                'Oczekuje na płatność', 'Płatność za pobraniem', 'Płatność anulowana',
                'Zamówienie opłacone', 'Oczekuje na potwierdzenie', 'Zamówienie anulowane', 
                'W trakcie częściowej realizacji', 'W trakcie realizacji'
            ])
            ->when($sellerId, function ($query, $sellerId) {
                return $query->where('seller_id', $sellerId);
            })
            ->groupBy('day')->orderBy('day', 'asc')->get();


        // Weekly revenue
        $weeklyRevenue = DB::table('orders_seller')
            ->selectRaw("
                TO_CHAR(created_at, 'IYYY-IW') as week,
                SUM(total * (1 - CAST(? AS DECIMAL))) as weekly_revenue,
                MIN(created_at) as week_start,
                MAX(created_at) as week_end
            ", [$tradePercentage])
            ->whereNotIn('status_order', [
                'Oczekuje na płatność', 'Płatność za pobraniem', 'Płatność anulowana',
                'Zamówienie opłacone', 'Oczekuje na potwierdzenie', 'Zamówienie anulowane', 
                'W trakcie częściowej realizacji', 'W trakcie realizacji'
            ])
            ->when($sellerId, function ($query, $sellerId) {
                return $query->where('seller_id', $sellerId);
            })
            ->groupBy('week')->orderBy('week', 'asc')->get();


        // Monthly revenue
        $monthlyRevenue = DB::table('orders_seller')
            ->selectRaw("
                TO_CHAR(created_at, 'YYYY-MM') as month,
                SUM(total * (1 - CAST(? AS DECIMAL))) as monthly_revenue
            ", [$tradePercentage])
            ->whereNotIn('status_order', [
                'Oczekuje na płatność', 'Płatność za pobraniem', 'Płatność anulowana',
                'Zamówienie opłacone', 'Oczekuje na potwierdzenie', 'Zamówienie anulowane', 
                'W trakcie częściowej realizacji', 'W trakcie realizacji'
            ])
            ->when($sellerId, function ($query, $sellerId) {
                return $query->where('seller_id', $sellerId);
            })
            ->groupBy('month')->orderBy('month', 'asc')->get();

            
        // Yearly revenue
        $yearlyRevenue = DB::table('orders_seller')
            ->selectRaw("
                TO_CHAR(created_at, 'YYYY') as year,
                SUM(total * (1 - CAST(? AS DECIMAL))) as yearly_revenue
            ", [$tradePercentage])
            ->whereNotIn('status_order', [
                'Oczekuje na płatność', 'Płatność za pobraniem', 'Płatność anulowana',
                'Zamówienie opłacone', 'Oczekuje na potwierdzenie', 'Zamówienie anulowane', 
                'W trakcie częściowej realizacji', 'W trakcie realizacji'
            ])
            ->when($sellerId, function ($query, $sellerId) {
                return $query->where('seller_id', $sellerId);
            })
            ->groupBy('year')->orderBy('year', 'asc')->get();

        return response()->json([
            'daily' => $dailyRevenue,
            'weekly' => $weeklyRevenue,
            'monthly' => $monthlyRevenue,
            'yearly' => $yearlyRevenue,
        ]);
    }

}
