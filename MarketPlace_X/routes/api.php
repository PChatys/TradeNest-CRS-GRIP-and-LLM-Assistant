<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\UserController;
use App\Http\Controllers\API\ClientsController;
use App\Http\Controllers\API\RestApiRegisteredUserController;
use App\Http\Controllers\API\RestApiSellerController;
use App\Http\Controllers\API\RestApiProductController;
use App\Http\Controllers\API\RestApiCategoryController;
use App\Http\Controllers\API\RestApiProductRatingController;
use App\Http\Controllers\API\RestApiPrizesController;
use App\Http\Controllers\API\RestApiPointController;
use App\Http\Controllers\API\RestApiPrizeUsedController;
use App\Http\Controllers\API\RestApiMessageController;
use  App\Http\Controllers\API\RestApiBasketController;
use App\Http\Controllers\API\RestApiMessageArchiveController;
use App\Http\Controllers\API\RestApiUserArchiveController;
use App\Http\Controllers\API\RestApiSellerRatingController;
use App\Http\Controllers\API\RestApiOrderController;
use App\Http\Controllers\API\RestApiConditionsForAwardingPointsController;
use App\Http\Controllers\API\RestApiDeliveryController;
use App\Http\Controllers\API\RestApiEmployeeController;
use App\Http\Controllers\API\RestApiOrderArchiveController;
use App\Http\Controllers\API\RestApiShippingAddressListController;
use App\Http\Controllers\API\RestApiFavoriteController;
use App\Http\Controllers\API\RestApiPackageController;
use App\Http\Controllers\PaymentController;
use App\Http\Middleware\CheckAuthWithoutRedirect;
use Illuminate\Auth\Events\Registered;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\API\RestApiStatisticsController;

###################################################################
//######################Security###################################

//auth.all - all users
//auth.client - only client
//auth.employee - only employee
//auth.seller - only seller
//auth.employee_and_client - employee and client
//auth.employee_and_seller - employee and seller
###################################################################


Route::middleware('guest')->group(function () {
 
    Route::post('/register/new',[RestApiRegisteredUserController::class, 'NewRegister']); // Register new user

    
    
});

//Route::prefix('api')->group(function () {1
    Route::middleware('api')->group(function () {


        //Statistics
        Route::middleware(['web', 'auth.employee_and_seller'])->get('/statistics/orders/', [RestApiStatisticsController::class, 'getOrderStatistics']);
        Route::middleware(['web', 'auth.employee_and_seller'])->get('/statistics/revenue/', [RestApiStatisticsController::class, 'getRevenueStatistics']);


        //Users
        Route::middleware(['web', 'auth.employee' ])->get('/users/list', [UserController::class, 'index']);  // List users
        ////////////////////////////////////////////////////////////////////////////////////////////////////////////
        Route::middleware(['web', 'auth.all'])->delete('/users/delete/', [RestApiUserArchiveController::class, 'store']); // Delete user  // Delete user and add user to archive_users table
        Route::middleware(['web', 'auth.all'])->put('/users/update', [UserController::class, 'update']);// Update user (Univesal update data in clients table and sellers table) || Aktualizacja uzytkownikow w tabeeli archiwum uzytkownikow
        Route::middleware(['web', 'auth.all'])->patch('/users/update/{id}', [UserController::class, 'update']); // Update user

        Route::middleware(['web', 'auth.employee'])->put('/users/update_is_blocked ', [UserController::class, 'update_is_blocked']); // Update is_blocked user

        Route::middleware(['web', 'auth.employee_and_client' ])->post('/users/add_other_type_account' , [RegisteredUserController::class, 'add_other_type_account']); // Add other type account
        ////////////////////////////////////////////////////////////////////////////////////////////////////////////

        //Cliets
        Route::middleware(['web', 'auth.employee'])->get('/clients/list', [ClientsController::class, 'index']); // List clients
        Route::middleware(['web', 'auth.employee_and_client' ])->get('/clients/show_user_id', [ClientsController::class, 'showClients']); // Show client by user_id
        
        //Sellers [ Security done]
        Route::middleware(['web', 'auth.employee'])->get('/sellers/list', [RestApiSellerController::class, 'index']); // List sellers
        ##[ No security]
        Route::get('/sellers/show', [RestApiSellerController::class, 'show']); // Show seller by user_id
        Route::get('/sellers/show_user_id', [RestApiSellerController::class, 'showUser']); // Show seller with user_id
        Route::middleware(['web', 'auth.employee_and_seller'])->get('/sellers/show_seller_by_user_id', [RestApiSellerController::class, 'showUserbyUserID']); // Show seller by seller_id


        //Employee
        Route::middleware(['web', 'auth.employee'])->post('/employee/register', [UserController::class, 'NewRegisterEmployee']); // Register employee
        Route::middleware(['web', 'auth.employee'])->get('/employee/show_user_id', [RestApiEmployeeController::class, 'showEmployee']); // Show employee by user_id
        Route::middleware(['web', 'auth.employee'])->get('/employee/list', [RestApiEmployeeController::class, 'index']); // List employees
        





        //Filter products [ No security]
        Route::get('/products/filter', [RestApiProductController::class, 'products_filter']);


        //Rating products [Security done]
        Route::middleware(['web', 'auth.employee'])->get('/rating_products/list', [RestApiProductRatingController::class, 'index']); // List rating products
        Route::middleware(['web', 'auth.employee_and_client'])->post('/rating_products/add', [RestApiProductRatingController::class, 'store']); // Add rating product
        ##[ No security]
        Route::get('/rating_products/show/{id}', [RestApiProductRatingController::class, 'show']); // Show rating product by id
        Route::get('/rating_products/show_product/{id}', [RestApiProductRatingController::class, 'show_by_id_product']); // Show rating product by id_product
        Route::get('/rating_products/show_rating_product', [RestApiProductRatingController::class, 'show_rating_by_product_id']); // Show rating product by id_product
        ##[Security done]
        Route::middleware(['web', 'auth.all'])->delete('/rating_products/delete/{id}', [RestApiProductRatingController::class, 'destroy']); // Delete rating product
        Route::middleware(['web', 'auth.employee_and_seller'])->put('/rating_products/update/{id}', [RestApiProductRatingController::class, 'update']); // Update rating product
        Route::middleware(['web', 'auth.employee_and_seller'])->patch('/rating_products/update/{id}', [RestApiProductRatingController::class, 'update']); // Update rating product
        
        //Products [Security  done]
        Route::middleware(['web', 'auth.employee'])->get('/products/list', [RestApiProductController::class, 'index']);   // List products
        // potem dodac "middleware(['web', 'auth.seller'])->"
        Route::post('/products/add', [RestApiProductController::class, 'store']);   // Add product
        Route::middleware(['web', 'auth.employee_and_seller'])->delete('/products/delete/{id}', [RestApiProductController::class, 'destroy']); // Delete product
        Route::middleware(['web', 'auth.seller'])->put('/products/update/{id}', [RestApiProductController::class, 'update']); // Update product
        Route::middleware(['web', 'auth.seller'])->patch('/products/update/{id}', [RestApiProductController::class, 'update']); // Update product
        Route::get('/products/list_seller/{id}', [RestApiProductController::class, 'showBySeller']); // Show product by id_seller
        Route::get('/products/list_category/{id}', [RestApiProductController::class, 'showByCategory']); // Show product by id_category
        Route::middleware(['web', 'auth.seller'])->post('/products/update_photo/{id}', [RestApiProductController::class, 'update_photo']); // Update photo product

        Route::get('/products/count_product/seller', [RestApiProductController::class, 'count_all_product_by_seller_id']); // Count product in seller
        Route::get('/product/filter/seller', [RestApiProductController::class, 'filter_product_seller_id']); // Filter product by seller_id
        Route::get('/products/{id}', [RestApiProductController::class, 'show']);   // Show product


        //Product cookie [No security]
        Route::get('/prodcts/cookie', [RestApiProductController::class, 'product_is_exist_cookie']); // Get cookie
        
    
        //Category products [ Security done]
        Route::get('/categories/list', [RestApiCategoryController::class, 'index']);  // List categories
        Route::get('/categories/list/group_category', [RestApiCategoryController::class, 'get_group_category']);  // List group categories form main category
        Route::get('/categories/list/category', [RestApiCategoryController::class, 'get_category']);  // List categories from group category
        Route::get('/categories/list/sub_category', [RestApiCategoryController::class, 'get_sub_category']);  // List sub categories from category


        Route::middleware(['web', 'auth.employee'])->post('/categories/add_main', [RestApiCategoryController::class, 'store_main_category']);  // Add main category
        Route::middleware(['web', 'auth.employee'])->post('/categories/add_group', [RestApiCategoryController::class, 'store_group_category']);  // Add group category
        Route::middleware(['web', 'auth.employee'])->post('/categories/add', [RestApiCategoryController::class, 'store']);  // Add category

        
        Route::middleware(['web', 'auth.employee'])->delete('/categories/delete_main/{id}', [RestApiCategoryController::class, 'destroy_main_category']); // Delete main category
        Route::middleware(['web', 'auth.employee'])->delete('/categories/delete_group/{id}', [RestApiCategoryController::class, 'destroy_group_category']); // Delete group category
        Route::middleware(['web', 'auth.employee'])->delete('/categories/delete/{id}', [RestApiCategoryController::class, 'destroy_category']); // Delete category

        Route::middleware(['web', 'auth.employee'])->put('/categories/update_main', [RestApiCategoryController::class, 'update_main_category']); // Update main category
        Route::middleware(['web', 'auth.employee'])->patch('/categories/update_main', [RestApiCategoryController::class, 'update_main_category']); // Update main category
        Route::middleware(['web', 'auth.employee'])->put('/categories/update_group', [RestApiCategoryController::class, 'update_group_category']); // Update group category
        Route::middleware(['web', 'auth.employee'])->patch('/categories/update_group', [RestApiCategoryController::class, 'update_group_category']); // Update group category
        Route::middleware(['web', 'auth.employee'])->put('/categories/update', [RestApiCategoryController::class, 'update']); // Update category
        Route::middleware(['web', 'auth.employee'])->patch('/categories/update', [RestApiCategoryController::class, 'update']); // Update category


        Route::get('/categories/all_categories_in_seller', [RestApiCategoryController::class, 'get_sub_category']); // Show main category by id




        //Favorite [Security done]

        Route::middleware(['web', 'auth.employee'])->get('/favorites/list', [RestApiFavoriteController::class, 'index']);  // List favorites products
        Route::middleware(['web', 'auth.client'])->post('/favorites/add', [RestApiFavoriteController::class, 'store']);  // Add favorite product
        Route::middleware(['web', 'auth.client'])->delete('/favorites/delete', [RestApiFavoriteController::class, 'destroy']); // Delete favorite product
        Route::middleware(['web', 'auth.client'])->get('/favorites/show', [RestApiFavoriteController::class, 'show']); // Show favorite by user_id

        //Basket count[Security done]

        Route::middleware(['web', 'auth.client'])->get('/basket/count/{id}', [RestApiBasketController::class, 'count_product_in_basket']);  // Count product in basket

        //Basket [Security done]
        Route::middleware(['web', 'auth.employee' ])->get('/basket/list', [RestApiBasketController::class, 'index']);
        Route::middleware(['web', 'auth.client'])->post('/basket/add', [RestApiBasketController::class, 'store']);  // Add basket and update
        Route::middleware(['web', 'auth.client'])->put('/basket/update', [RestApiBasketController::class, 'update']); // Update basket by id content_basket
        Route::middleware(['web', 'auth.client'])->patch('/basket/update', [RestApiBasketController::class, 'update']); // Update basket by id content_basket
        Route::middleware(['web', 'auth.client'])->delete('/basket/delete/{id}', [RestApiBasketController::class, 'destroy']); // Delete basket by id user 
        Route::delete('/basket/destroy_session_shopping_by_user_id/{id}', [RestApiBasketController::class, 'destroy_session_shopping_by_user_id']); // Delete basket by id user
        Route::middleware(['web', 'auth.client'])->get('/basket/show_by_user_id/{id}', [RestApiBasketController::class, 'show_basket_user']); // Show basket by id user

        
        //Rating seller  [Security done]
        Route::middleware(['web', 'auth.employee' ])->get('/rating_sellers/list', [RestApiSellerRatingController::class, 'index']);  // List rating sellers
        Route::middleware(['web', 'auth.employee_and_client' ])->post('/rating_sellers/add', [RestApiSellerRatingController::class, 'store']);  // Add rating seller
        Route::get('/rating_sellers/show/{id}', [RestApiSellerRatingController::class, 'show']); // Show rating seller by id(One)
        Route::get('/rating_sellers/show_seller/{id}', [RestApiSellerRatingController::class, 'show_by_id_seller']); // Show rating seller by id_seller
        Route::get('/rating_sellers/show_rating_seller', [RestApiSellerRatingController::class, 'show_rating_by_seller_id']); // Show rating seller by id_seller
        Route::middleware(['web', 'auth.employee_and_client' ])->delete('/rating_sellers/delete/{id}', [RestApiSellerRatingController::class, 'destroy']); // Delete rating seller
        Route::middleware(['web', 'auth.client' ])->put('/rating_sellers/update/{id}', [RestApiSellerRatingController::class, 'update']); // Update rating seller
        Route::middleware(['web', 'auth.client' ])->patch('/rating_sellers/update/{id}', [RestApiSellerRatingController::class, 'update']); // Update rating seller

        
        //Prize [Security done]
        Route::middleware(['web', 'auth.employee' ])->get('/prizes/list', [RestApiPrizesController::class, 'index']);  // List prizes
        Route::middleware(['web', 'auth.seller'])->post('/prizes/add', [RestApiPrizesController::class, 'store']);  // Add prize
        Route::middleware(['web', 'auth.employee_and_seller'])->delete('/prizes/delete/{id}', [RestApiPrizesController::class, 'destroy']); // Delete prize
        Route::middleware(['web', 'auth.seller'])->put('/prizes/update/{id}', [RestApiPrizesController::class, 'update']); // Update prize
        Route::middleware(['web', 'auth.seller'])->patch('/prizes/update/{id}', [RestApiPrizesController::class, 'update']); // Update prize
        Route::middleware(['web', 'auth.all'])->get('/prizes/list_seller/{id}', [RestApiPrizesController::class, 'show_by_seller']); // Show prize by id_seller

        
       //Point [Security done]
        Route::middleware(['web', 'auth.employee' ])->get('/points/list', [RestApiPointController::class, 'index']);  // List points
        Route::middleware(['web', 'auth.all'])->post('/points/add', [RestApiPointController::class, 'store']);  // Add points
        Route::middleware(['web', 'auth.employee_and_seller'])->delete('/points/delete/{id}', [RestApiPointController::class, 'destroy']); // Delete points
        Route::middleware(['web', 'auth.all'])->get('/points/show_point_for_user', [RestApiPointController::class, 'show_point_for_user']); // Show points by client_id
        Route::middleware(['web', 'auth.all'])->get('/points/show_point_for_user_shop', [RestApiPointController::class, 'show_point_for_user_shop']); // Show points by client_id and seller_id

        //Prize usage [Security done]
        Route::middleware(['web', 'auth.employee' ])->get('/prizes_usage/list', [RestApiPrizeUsedController::class, 'index']);  // List prizes usage
        Route::middleware(['web', 'auth.client'])->post('/prizes_usage/add', [RestApiPrizeUsedController::class, 'store']);  // Add prize usage
        Route::middleware(['web', 'auth.employee_and_client'])->delete('/prizes_usage/delete/{id}', [RestApiPrizeUsedController::class, 'destroy']); // Delete prize usage
       
        //Conditions_for_awarding_points [Security done]
        Route::middleware(['web', 'auth.employee' ])->get('/conditions_for_awarding_points/list', [RestApiConditionsForAwardingPointsController::class, 'index']);  // List conditions for awarding points
        Route::middleware(['web', 'auth.seller'])->post('/conditions_for_awarding_points/add', [RestApiConditionsForAwardingPointsController::class, 'store']);  // Add conditions for awarding points
        Route::middleware(['web', 'auth.employee_and_seller'])->delete('/conditions_for_awarding_points/delete/{id}', [RestApiConditionsForAwardingPointsController::class, 'destroy']); // Delete conditions for awarding points
        Route::middleware(['web', 'auth.seller'])->put('/conditions_for_awarding_points/update/{id}', [RestApiConditionsForAwardingPointsController::class, 'update']); // Update conditions for awarding points
        Route::middleware(['web', 'auth.seller'])->patch('/conditions_for_awarding_points/update/{id}', [RestApiConditionsForAwardingPointsController::class, 'update']); // Update conditions for awarding points
        ##[No security]
        Route::get('/conditions_for_awarding_points/show/{id}', [RestApiConditionsForAwardingPointsController::class, 'show_by_seller']); // Show conditions for awarding points by id
        Route::get('/conditions_for_awarding_points/show_seller/{id}', [RestApiConditionsForAwardingPointsController::class, 'show_by_seller']); // Show conditions for awarding points by id_seller

        //Messages [Security done]
        Route::middleware(['web', 'auth.employee' ])->get('/messages/list', [RestApiMessageController::class, 'index']);  // List messages
        Route::middleware(['web', 'auth.all'])->post('/messages/add', [RestApiMessageController::class, 'store']);  // Add message (name is source path your file[Attachment !!!])
        Route::middleware(['web', 'auth.employee' ])->delete('/messages/delete/{id}', [RestApiMessageController::class, 'destroy']); // Delete message by message id
        Route::middleware(['web', 'auth.employee' ])->delete('/messages/delete_by_chat_id/{chat_id}', [RestApiMessageController::class, 'destroy_by_chat_id']); // Delete messages by chat_id
        Route::middleware(['web', 'auth.all'])->get('/messages/show_chat_by_user_id/{id}', [RestApiMessageController::class, 'show_chat_by_user_id']); // Show message by chat_id
        Route::middleware(['web', 'auth.all'])->get('/messages/show_chat_id/{id}', [RestApiMessageController::class, 'show_chat_id']); // Show message by sender_id


        // Shipping address list [Security done]
        Route::middleware(['web', 'auth.employee' ])->get('/shipping_address/list', [RestApiShippingAddressListController::class, 'index']);  // List shipping address
        Route::middleware(['web', 'auth.employee_and_client' ])->post('/shipping_address/add', [RestApiShippingAddressListController::class, 'store']);  // Add shipping address
        Route::middleware(['web', 'auth.employee_and_client' ])->delete('/shipping_address/delete', [RestApiShippingAddressListController::class, 'destroy']); // Delete shipping address by id
        Route::middleware(['web', 'auth.client' ])->put('/shipping_address/update', [RestApiShippingAddressListController::class, 'update']); // Update shipping address by id
        Route::middleware(['web', 'auth.client' ])->patch('/shipping_address/update', [RestApiShippingAddressListController::class, 'update']); // Update shipping address by id
        Route::middleware(['web', 'auth.employee_and_client' ])->get('/shipping_address/show_by_user_id', [RestApiShippingAddressListController::class, 'show_by_user_id']); // Show shipping address by id user
        
        //Archive messages [Security done]
        Route::middleware(['web', 'auth.employee' ])->get('/archive_messages/list', [RestApiMessageArchiveController::class, 'index']);  // List archive messages
        Route::middleware(['web', 'auth.employee' ])->post('/archive_messages/add', [RestApiMessageArchiveController::class, 'store']);  // Add archive chat 
        Route::middleware(['web', 'auth.employee' ])->delete('/archive_messages/delete/{id}', [RestApiMessageArchiveController::class, 'destroy']); // Delete archive chat by chat_id

        //Archive users (dokonczyc chat , zalaczniki i zamowinia wykonane !!!!!!)
        //This RestApi controller is delete user and add user to archive_users table !!!!!! [Security done]
        Route::middleware(['web', 'auth.all'])->post('/archive_users/add', [RestApiUserArchiveController::class, 'store']);  // Delete user and add user to archive_users table 

        //Order details
        Route::middleware(['web', 'auth.employee_and_client' ])->post('/order_details/add', [RestApiOrderController::class, 'store']);  // Add order details 
        Route::middleware(['web', 'auth.employee' ])->get('/order_details/list', [RestApiOrderController::class, 'index']);  // List order details [Employee] - All orders
        Route::middleware(['web', 'auth.all'])->get('/order_details/seller', [RestApiOrderController::class, 'index_order_seller_id']);  // Show order details by seller_id 
        
        //List order items [ Security done]
        Route::middleware(['web', 'auth.all'])->get('/order_details/list_items', [RestApiOrderController::class, 'show_items_in_order']); // List order details
        Route::middleware(['web', 'auth.employee_and_client'])->get('/order_details/list/user', [RestApiOrderController::class, 'show_orders_users_list']); // List order details by user_id [Security !!!!!!!! 
        Route::middleware(['web', 'auth.seller'])->get('/order_details/list/seller', [RestApiOrderController::class, 'show_order_for_seller']); // List order details by seller_id [ Security !!!!!!!

        //List payments [ Security done]
        Route::middleware(['web', 'auth.employee' ])->get('/payment/list', [RestApiOrderController::class, 'show_payments']); // List payments
        Route::post('/payment/show_payment_by_order_id', [PaymentController::class, 'download_status_payment']); // Show payment by order_id
        Route::post('/payment/change_status_cash', [PaymentController::class, 'change_status_payment_cash']); // Change status cash
    
        //Archive orders
        Route::middleware(['web', 'auth.all' ])->post('/archive_orders/add', [RestApiOrderArchiveController::class, 'store']);  // Add archive order details 
        Route::middleware(['web', 'auth.employee' ])->get('/archive_orders/list', [RestApiOrderArchiveController::class, 'index']);  // List archive order details [Employee] - All orders middleware(['web', 'auth.all' ])
        Route::middleware(['web', 'auth.all' ])->get('/archive_orders/show_order_id', [RestApiOrderArchiveController::class, 'show_by_order_id']);  // Show archive order details by order_id 
        Route::middleware(['web', 'auth.all' ])->get('/archive_orders/show_items_in_order', [RestApiOrderArchiveController::class, 'show_items_in_order']);  // Show archive order details by order_id 
        Route::middleware(['web', 'auth.all' ])->get('/archive_orders/show_order_address' , [RestApiOrderArchiveController::class, 'show_order_address']); // Show archive order address by order_id 
        Route::middleware(['web', 'auth.employee' ])->delete('/archive_orders/delete', [RestApiOrderArchiveController::class, 'destroy']); // Delete archive order details by order_id



        //Package
        Route::middleware(['web', 'auth.employee' ])->get('package/list', [RestApiPackageController::class, 'index']);  // List package
        Route::middleware(['web', 'auth.employee' ])->post('package/store', [RestApiPackageController::class, 'store']); // Add package
        Route::middleware(['web', 'auth.employee' ])->put('package/update', [RestApiPackageController::class, 'update']); // Update package
        Route::middleware(['web', 'auth.employee' ])->delete('package/delete', [RestApiPackageController::class, 'destroy']); // Delete package

        Route::middleware(['web', 'auth.all' ])->get('/package/calculating_package_size', [RestApiDeliveryController::class, 'calculatePackageSize']); // Calculating package size middleware(['web', 'auth.all' ])->

    
        
        //Change status order

        Route::middleware(['web', 'auth.all' ])->post('/order/change_status_order', [RestApiOrderController::class, 'change_status_order']); // Change status order
       //Employee


       //Acount payment employee



       // Tested API not included in the documentation

       Route::post('/products/change_size_quantity/down' , [RestApiProductController::class, 'change_size_quantity_down']); // Change size quantity downS
        Route::post('/products/change_size_quantity/up' , [RestApiProductController::class, 'change_size_quantity_up']); // Change size quantity up
        Route::post('/test' , [PaymentController::class, 'test']); // Test
      

    });
//});

?>