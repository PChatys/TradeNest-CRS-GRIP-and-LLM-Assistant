# 🛒 TradeNest E-commerce Platform

**TradeNest** is a *marketplace* e-commerce platform built with **PHP (Laravel)**, **JavaScript (React)**, and **PostgreSQL** as part of an engineering thesis project. The system supports buyer, seller, and administrator roles and includes features such as an offer catalog and search engine, session-based shopping cart, order and delivery management, a loyalty program, messaging with attachments, data archiving, and online payments via **PayU** and **BLIK**.

## 📸 Screenshots

### Home Page
<img src="https://github.com/user-attachments/assets/86c7687e-4466-45fe-924f-75d633247bf5" alt="Home Page" width="100%" />

### Shopping Flow (Buyer)

#### Cart and Payment Selection (PayU / BLIK)
<img src="https://github.com/user-attachments/assets/28eae720-c618-4d6e-afeb-29f5c51e4ae3" alt="Cart and Payment Selection" width="100%" />

#### Product Page
<img src="https://github.com/user-attachments/assets/1130dabd-f37d-42a1-a460-18c95a2a14e6" alt="Product Page" width="100%" />

#### PayU Payment Gateway
<img src="https://github.com/user-attachments/assets/b23424e2-8d52-44b6-b6aa-09971f35d8c6" alt="PayU Payment Gateway" width="100%" />

#### Payment Confirmation
<img src="https://github.com/user-attachments/assets/1d6af159-f103-4010-b2cf-d3c8b0c1ff56" alt="Payment Confirmation" width="100%" />

#### Order History
<img src="https://github.com/user-attachments/assets/50d91b31-78a4-44a9-81fd-2fa7c0d79ba1" alt="Order History" width="100%" />

### Management Panels (Seller and Administrator)

#### Seller Panel (Offers)
<img src="https://github.com/user-attachments/assets/b5452d61-1a8a-4733-b41b-5f83b18d3cd0" alt="Seller Panel - Offers" width="100%" />

#### Seller Statistics
<img src="https://github.com/user-attachments/assets/f4e32f28-e85c-4d59-8e57-5f77bdf0eed6" alt="Seller Statistics" width="100%" />

#### Order Management (Seller)
<img src="https://github.com/user-attachments/assets/d10bb258-49bc-47e2-b015-2ba4aad75263" alt="Order Management - Seller" width="100%" />

#### Administrator Panel
<img src="https://github.com/user-attachments/assets/6f386565-2030-4ae5-95a2-e2c825bebc7c" alt="Administrator Panel" width="100%" />

---

## 👨‍💻 Scope of Responsibilities

### Patryk Chatys - Lead Author

As the lead author of the application, I was responsible for system architecture, server-side operation, and the end-to-end transactional flow:

- **Backend Architecture and Implementation (PHP / Laravel):** Designing the platform's business logic based on the MVC pattern and RESTful API architecture
- **Relational Database Design and Implementation (PostgreSQL):** Designing the complete ERD schema divided into 7 thematic sections
- **REST API Controllers Implementation:** Building controllers handling CRUD operations, full-text search, category-tree filtering, sorting and pagination, authentication (`Laravel Breeze` / `Sanctum`), and automated processing and conversion of uploaded images to `.webp`
- **End-to-End Payment Module:** Implementing payments end-to-end, from client-side payment method selection components and **OpenPayU** library integration (PayU and BLIK) to webhook notification handling (`payment.notify`) and automated order status updates
- **Integration Testing and API Verification:** Developing test scenarios in **PHPUnit** (including product creation, editing, deletion, file validation, and permission checks) and testing requests using Postman and Ngrok tunneling

### Kacper Biegański - Co-author

- **UI Layer and Frontend Components:** Designing the user interface (UI/UX), view layouts (including home page, product view, seller panel, order details, buyer panel, and administrator panel), and React.js frontend components integrated with the API
- **Frontend Testing:** Preparing and running unit tests for React components

---

## ✨ Features

### 🛍️ Buyer and General Features

- **Registration and Login:** Account creation with email verification, password hashing (`bcrypt`), session management, and blocking access for suspended accounts.
- **Search, Filtering, and Sorting:** Filtering by categories (`category_id`, `group_category_id`, `main_category_id`), keyword search (`search_phrase`) across names, descriptions, and categories, sorting (`price_asc`, `price_desc`, `rating_asc`, `rating_desc`, `name_asc`, `name_desc`), and pagination.
- **Cart and Orders:** Session-based shopping cart (`UUID`), adding/updating items, selecting shipping address and carrier (including DPD, FedEx, DHL, InPost), viewing order history, and canceling orders.
- **Online Payments:** Payment initialization via **PayU** (`OpenPayU_Order`) supporting **BLIK** and online payment methods, return redirection (`continueUrl`), and transaction status notifications (`notifyUrl`).
- **Favorites, Reviews, and Messages:** Adding products to favorites, rating (1-5) and reviewing products and sellers, and messaging with attachments.

### 🏪 Seller

- **Product Management (CRUD):** Adding products with image conversion to `.webp`, editing product fields, updating/removing/reordering images, and deleting products along with reviews and files on the server.
- **Order Management:** Viewing orders and updating their statuses (such as *In progress*, *In delivery*).
- **Loyalty Program:** Defining point-awarding rules based on order value and reward tiers in the form of discounts.

### 🛡️ Administrator and Archiving

- **Administration:** Managing users (clients, sellers, employees), blocking accounts, deleting reviews, managing categories, adding/editing/deleting shipping options, and managing orders.
- **Archiving:** Storing and deleting archived data for users, contacts, products, images, orders, and messages.

---

## 🔌 All API Endpoints

Below is a list of all endpoints defined in the application routes file (along with assigned controllers, methods, and role middleware: `auth.all`, `auth.client`, `auth.seller`, `auth.employee`, `auth.employee_and_client`, `auth.employee_and_seller`, as well as payment routes from `PaymentController`).

### Registration and Statistics

- `POST /register/new` (`RestApiRegisteredUserController@NewRegister`, `guest`) - register a new user
- `GET /statistics/orders/` (`RestApiStatisticsController@getOrderStatistics`, `web`, `auth.employee_and_seller`) - order statistics
- `GET /statistics/revenue/` (`RestApiStatisticsController@getRevenueStatistics`, `web`, `auth.employee_and_seller`) - revenue statistics

### Users, Clients, Sellers, and Employees

- `GET /users/list` (`UserController@index`, `web`, `auth.employee`) - list users
- `DELETE /users/delete/` (`RestApiUserArchiveController@store`, `web`, `auth.all`) - delete user and move to archive
- `PUT /users/update` (`UserController@update`, `web`, `auth.all`) - update user data (clients, sellers, and archive)
- `PATCH /users/update/{id}` (`UserController@update`, `web`, `auth.all`) - partially update user data by ID
- `PUT /users/update_is_blocked` (`UserController@update_is_blocked`, `web`, `auth.employee`) - update user account lock status (`is_blocked`)
- `POST /users/add_other_type_account` (`RegisteredUserController@add_other_type_account`, `web`, `auth.employee_and_client`) - add another account type
- `GET /clients/list` (`ClientsController@index`, `web`, `auth.employee`) - list clients
- `GET /clients/show_user_id` (`ClientsController@showClients`, `web`, `auth.employee_and_client`) - get client data by `user_id`
- `GET /sellers/list` (`RestApiSellerController@index`, `web`, `auth.employee`) - list sellers
- `GET /sellers/show` (`RestApiSellerController@show`) - get seller by `user_id`
- `GET /sellers/show_user_id` (`RestApiSellerController@showUser`) - get seller data from `user_id`
- `GET /sellers/show_seller_by_user_id` (`RestApiSellerController@showUserbyUserID`, `web`, `auth.employee_and_seller`) - get seller by `seller_id`
- `POST /employee/register` (`UserController@NewRegisterEmployee`, `web`, `auth.employee`) - register an employee
- `GET /employee/show_user_id` (`RestApiEmployeeController@showEmployee`, `web`, `auth.employee`) - get employee data by `user_id`
- `GET /employee/list` (`RestApiEmployeeController@index`, `web`, `auth.employee`) - list employees

### Products and Categories

- `GET /products/filter` (`RestApiProductController@products_filter`) - filter, search by phrase, sort, and paginate products
- `GET /products/list` (`RestApiProductController@index`, `web`, `auth.employee`) - list all products
- `GET /products/{id}` (`RestApiProductController@show`) - get single product details
- `POST /products/add` (`RestApiProductController@store`, `web`, `auth.seller`) - add a new product with image handling (`.webp`)
- `DELETE /products/delete/{id}` (`RestApiProductController@destroy`, `web`, `auth.employee_and_seller`) - delete product along with reviews and files
- `PUT /products/update/{id}` (`RestApiProductController@update`, `web`, `auth.seller`) - full product data update
- `PATCH /products/update/{id}` (`RestApiProductController@update`, `web`, `auth.seller`) - partial product data update
- `GET /products/list_seller/{id}` (`RestApiProductController@showBySeller`) - list products for a given seller (`id_seller`)
- `GET /products/list_category/{id}` (`RestApiProductController@showByCategory`) - list products for a given category (`id_category`)
- `POST /products/update_photo/{id}` (`RestApiProductController@update_photo`, `web`, `auth.seller`) - update, add, remove, and reorder product photos
- `GET /products/count_product/seller` (`RestApiProductController@count_all_product_by_seller_id`) - count seller's products
- `GET /product/filter/seller` (`RestApiProductController@filter_product_seller_id`) - filter products by `seller_id`
- `GET /products/cookie` (`RestApiProductController@product_is_exist_cookie`) - read product cookie
- `POST /products/change_size_quantity/down` (`RestApiProductController@change_size_quantity_down`) - decrease quantity
- `POST /products/change_size_quantity/up` (`RestApiProductController@change_size_quantity_up`) - increase quantity
- `GET /categories/list` (`RestApiCategoryController@index`) - list categories
- `GET /categories/list/group_category` (`RestApiCategoryController@get_group_category`) - list category groups for a main category
- `GET /categories/list/category` (`RestApiCategoryController@get_category`) - list categories for a category group
- `GET /categories/list/sub_category` (`RestApiCategoryController@get_sub_category`) - list subcategories for a category
- `POST /categories/add_main` (`RestApiCategoryController@store_main_category`, `web`, `auth.employee`) - add main category
- `POST /categories/add_group` (`RestApiCategoryController@store_group_category`, `web`, `auth.employee`) - add category group
- `POST /categories/add` (`RestApiCategoryController@store`, `web`, `auth.employee`) - add category
- `DELETE /categories/delete_main/{id}` (`RestApiCategoryController@destroy_main_category`, `web`, `auth.employee`) - delete main category
- `DELETE /categories/delete_group/{id}` (`RestApiCategoryController@destroy_group_category`, `web`, `auth.employee`) - delete category group
- `DELETE /categories/delete/{id}` (`RestApiCategoryController@destroy_category`, `web`, `auth.employee`) - delete category
- `PUT /categories/update_main` (`RestApiCategoryController@update_main_category`, `web`, `auth.employee`) - update main category
- `PATCH /categories/update_main` (`RestApiCategoryController@update_main_category`, `web`, `auth.employee`) - partially update main category
- `PUT /categories/update_group` (`RestApiCategoryController@update_group_category`, `web`, `auth.employee`) - update category group
- `PATCH /categories/update_group` (`RestApiCategoryController@update_group_category`, `web`, `auth.employee`) - partially update category group
- `PUT /categories/update` (`RestApiCategoryController@update`, `web`, `auth.employee`) - update category
- `PATCH /categories/update` (`RestApiCategoryController@update`, `web`, `auth.employee`) - partially update category
- `GET /categories/all_categories_in_seller` (`RestApiCategoryController@get_sub_category`) - get categories assigned in seller context

### Product and Seller Ratings & Favorites

- `GET /rating_products/list` (`RestApiProductRatingController@index`, `web`, `auth.employee`) - list product ratings
- `POST /rating_products/add` (`RestApiProductRatingController@store`, `web`, `auth.employee_and_client`) - add product rating/review
- `GET /rating_products/show/{id}` (`RestApiProductRatingController@show`) - get product rating by ID
- `GET /rating_products/show_product/{id}` (`RestApiProductRatingController@show_by_id_product`) - get product ratings by `id_product`
- `GET /rating_products/show_rating_product` (`RestApiProductRatingController@show_rating_by_product_id`) - get ratings by product ID
- `DELETE /rating_products/delete/{id}` (`RestApiProductRatingController@destroy`, `web`, `auth.all`) - delete product rating
- `PUT /rating_products/update/{id}` (`RestApiProductRatingController@update`, `web`, `auth.employee_and_seller`) - update product rating
- `PATCH /rating_products/update/{id}` (`RestApiProductRatingController@update`, `web`, `auth.employee_and_seller`) - partially update product rating
- `GET /rating_sellers/list` (`RestApiSellerRatingController@index`, `web`, `auth.employee`) - list seller ratings
- `POST /rating_sellers/add` (`RestApiSellerRatingController@store`, `web`, `auth.employee_and_client`) - add seller rating/review
- `GET /rating_sellers/show/{id}` (`RestApiSellerRatingController@show`) - get single seller rating by ID
- `GET /rating_sellers/show_seller/{id}` (`RestApiSellerRatingController@show_by_id_seller`) - get seller ratings by `id_seller`
- `GET /rating_sellers/show_rating_seller` (`RestApiSellerRatingController@show_rating_by_seller_id`) - get ratings by seller ID
- `DELETE /rating_sellers/delete/{id}` (`RestApiSellerRatingController@destroy`, `web`, `auth.employee_and_client`) - delete seller rating
- `PUT /rating_sellers/update/{id}` (`RestApiSellerRatingController@update`, `web`, `auth.client`) - update seller rating
- `PATCH /rating_sellers/update/{id}` (`RestApiSellerRatingController@update`, `web`, `auth.client`) - partially update seller rating
- `GET /favorites/list` (`RestApiFavoriteController@index`, `web`, `auth.employee`) - list favorite products
- `POST /favorites/add` (`RestApiFavoriteController@store`, `web`, `auth.client`) - add product to favorites
- `DELETE /favorites/delete` (`RestApiFavoriteController@destroy`, `web`, `auth.client`) - remove product from favorites
- `GET /favorites/show` (`RestApiFavoriteController@show`, `web`, `auth.client`) - get favorites by `user_id`

### Cart, Orders, Payments, and Shipping

- `GET /basket/count/{id}` (`RestApiBasketController@count_product_in_basket`, `web`, `auth.client`) - item count in cart
- `GET /basket/list` (`RestApiBasketController@index`, `web`, `auth.employee`) - list carts
- `POST /basket/add` (`RestApiBasketController@store`, `web`, `auth.client`) - add to cart or update contents
- `PUT /basket/update` (`RestApiBasketController@update`, `web`, `auth.client`) - update cart item (`content_basket`)
- `PATCH /basket/update` (`RestApiBasketController@update`, `web`, `auth.client`) - partially update cart item
- `DELETE /basket/delete/{id}` (`RestApiBasketController@destroy`, `web`, `auth.client`) - delete cart by user ID
- `DELETE /basket/destroy_session_shopping_by_user_id/{id}` (`RestApiBasketController@destroy_session_shopping_by_user_id`) - delete shopping session by user ID
- `GET /basket/show_by_user_id/{id}` (`RestApiBasketController@show_basket_user`, `web`, `auth.client`) - view user cart by ID
- `POST /order_details/add` (`RestApiOrderController@store`, `web`, `auth.employee_and_client`) - create an order
- `GET /order_details/list` (`RestApiOrderController@index`, `web`, `auth.employee`) - list all orders (employee view)
- `GET /order_details/seller` (`RestApiOrderController@index_order_seller_id`, `web`, `auth.all`) - order details by `seller_id`
- `GET /order_details/list_items` (`RestApiOrderController@show_items_in_order`, `web`, `auth.all`) - list items in an order
- `GET /order_details/list/user` (`RestApiOrderController@show_orders_users_list`, `web`, `auth.employee_and_client`) - list user orders by `user_id`
- `GET /order_details/list/seller` (`RestApiOrderController@show_order_for_seller`, `web`, `auth.seller`) - list seller orders by `seller_id`
- `POST /order/change_status_order` (`RestApiOrderController@change_status_order`, `web`, `auth.all`) - change order status
- `GET /payment/list` (`RestApiOrderController@show_payments`, `web`, `auth.employee`) - list payments
- `POST /payment/show_payment_by_order_id` (`PaymentController@download_status_payment`) - get payment status by `order_id`
- `POST /payment/change_status_cash` (`PaymentController@change_status_payment_cash`) - change cash payment status
- `PaymentController@createPayment` and routes `payment.notify` (`notifyUrl`) & `payment.success` (`continueUrl`) - initialize PayU / BLIK payment (`OpenPayU_Order::create`) and handle notifications/return
- `POST /test` (`PaymentController@test`) - test endpoint for payment controller
- `GET /shipping_address/list` (`RestApiShippingAddressListController@index`, `web`, `auth.employee`) - list shipping addresses
- `POST /shipping_address/add` (`RestApiShippingAddressListController@store`, `web`, `auth.employee_and_client`) - add shipping address
- `DELETE /shipping_address/delete` (`RestApiShippingAddressListController@destroy`, `web`, `auth.employee_and_client`) - delete shipping address by ID
- `PUT /shipping_address/update` (`RestApiShippingAddressListController@update`, `web`, `auth.client`) - update shipping address by ID
- `PATCH /shipping_address/update` (`RestApiShippingAddressListController@update`, `web`, `auth.client`) - partially update shipping address by ID
- `GET /shipping_address/show_by_user_id` (`RestApiShippingAddressListController@show_by_user_id`, `web`, `auth.employee_and_client`) - get shipping addresses by user ID
- `GET /package/list` (`RestApiPackageController@index`, `web`, `auth.employee`) - list package/parcel types
- `POST /package/store` (`RestApiPackageController@store`, `web`, `auth.employee`) - add package/parcel type
- `PUT /package/update` (`RestApiPackageController@update`, `web`, `auth.employee`) - update package/parcel type
- `DELETE /package/delete` (`RestApiPackageController@destroy`, `web`, `auth.employee`) - delete package/parcel type
- `GET /package/calculating_package_size` (`RestApiDeliveryController@calculatePackageSize`, `web`, `auth.all`) - calculate package size

### Loyalty Program (Rewards, Points, Rules)

- `GET /prizes/list` (`RestApiPrizesController@index`, `web`, `auth.employee`) - list rewards
- `POST /prizes/add` (`RestApiPrizesController@store`, `web`, `auth.seller`) - add reward
- `DELETE /prizes/delete/{id}` (`RestApiPrizesController@destroy`, `web`, `auth.employee_and_seller`) - delete reward
- `PUT /prizes/update/{id}` (`RestApiPrizesController@update`, `web`, `auth.seller`) - update reward
- `PATCH /prizes/update/{id}` (`RestApiPrizesController@update`, `web`, `auth.seller`) - partially update reward
- `GET /prizes/list_seller/{id}` (`RestApiPrizesController@show_by_seller`, `web`, `auth.all`) - list seller rewards by `id_seller`
- `GET /points/list` (`RestApiPointController@index`, `web`, `auth.employee`) - list points
- `POST /points/add` (`RestApiPointController@store`, `web`, `auth.all`) - add points
- `DELETE /points/delete/{id}` (`RestApiPointController@destroy`, `web`, `auth.employee_and_seller`) - delete points
- `GET /points/show_point_for_user` (`RestApiPointController@show_point_for_user`, `web`, `auth.all`) - client points by `client_id`
- `GET /points/show_point_for_user_shop` (`RestApiPointController@show_point_for_user_shop`, `web`, `auth.all`) - client points for a specific seller (`client_id` and `seller_id`)
- `GET /prizes_usage/list` (`RestApiPrizeUsedController@index`, `web`, `auth.employee`) - list redeemed rewards
- `POST /prizes_usage/add` (`RestApiPrizeUsedController@store`, `web`, `auth.client`) - record reward redemption
- `DELETE /prizes_usage/delete/{id}` (`RestApiPrizeUsedController@destroy`, `web`, `auth.employee_and_client`) - delete reward redemption entry
- `GET /conditions_for_awarding_points/list` (`RestApiConditionsForAwardingPointsController@index`, `web`, `auth.employee`) - list point-awarding rules
- `POST /conditions_for_awarding_points/add` (`RestApiConditionsForAwardingPointsController@store`, `web`, `auth.seller`) - add point-awarding rules
- `DELETE /conditions_for_awarding_points/delete/{id}` (`RestApiConditionsForAwardingPointsController@destroy`, `web`, `auth.employee_and_seller`) - delete point-awarding rules
- `PUT /conditions_for_awarding_points/update/{id}` (`RestApiConditionsForAwardingPointsController@update`, `web`, `auth.seller`) - update point-awarding rules
- `PATCH /conditions_for_awarding_points/update/{id}` (`RestApiConditionsForAwardingPointsController@update`, `web`, `auth.seller`) - partially update point-awarding rules
- `GET /conditions_for_awarding_points/show/{id}` (`RestApiConditionsForAwardingPointsController@show_by_seller`) - point-awarding rules by seller ID
- `GET /conditions_for_awarding_points/show_seller/{id}` (`RestApiConditionsForAwardingPointsController@show_by_seller`) - point-awarding rules by `id_seller`

### Messages and Archiving

- `GET /messages/list` (`RestApiMessageController@index`, `web`, `auth.employee`) - list messages
- `POST /messages/add` (`RestApiMessageController@store`, `web`, `auth.all`) - send a message (with attachment support)
- `DELETE /messages/delete/{id}` (`RestApiMessageController@destroy`, `web`, `auth.employee`) - delete message by ID
- `DELETE /messages/delete_by_chat_id/{chat_id}` (`RestApiMessageController@destroy_by_chat_id`, `web`, `auth.employee`) - delete messages for a given `chat_id`
- `GET /messages/show_chat_by_user_id/{id}` (`RestApiMessageController@show_chat_by_user_id`, `web`, `auth.all`) - get chat for user by ID
- `GET /messages/show_chat_id/{id}` (`RestApiMessageController@show_chat_id`, `web`, `auth.all`) - get messages by chat / sender ID
- `GET /archive_messages/list` (`RestApiMessageArchiveController@index`, `web`, `auth.employee`) - list archived messages
- `POST /archive_messages/add` (`RestApiMessageArchiveController@store`, `web`, `auth.employee`) - archive chat
- `DELETE /archive_messages/delete/{id}` (`RestApiMessageArchiveController@destroy`, `web`, `auth.employee`) - delete archived chat by `chat_id`
- `POST /archive_users/add` (`RestApiUserArchiveController@store`, `web`, `auth.all`) - delete user and move to `Users_archive`
- `POST /archive_orders/add` (`RestApiOrderArchiveController@store`, `web`, `auth.all`) - move order to archive
- `GET /archive_orders/list` (`RestApiOrderArchiveController@index`, `web`, `auth.employee`) - list archived orders
- `GET /archive_orders/show_order_id` (`RestApiOrderArchiveController@show_by_order_id`, `web`, `auth.all`) - archived order details by `order_id`
- `GET /archive_orders/show_items_in_order` (`RestApiOrderArchiveController@show_items_in_order`, `web`, `auth.all`) - archived order items by `order_id`
- `GET /archive_orders/show_order_address` (`RestApiOrderArchiveController@show_order_address`, `web`, `auth.all`) - archived order address by `order_id`
- `DELETE /archive_orders/delete` (`RestApiOrderArchiveController@destroy`, `web`, `auth.employee`) - delete archived order by `order_id`

---

## 🗄️ Database (PostgreSQL)

The **PostgreSQL** relational database ensures data integrity (primary and foreign keys, relationship constraints, ACID transactions, validation) as well as efficient data access, including pagination in API queries. The ERD schema is divided into **7 sections**:

<img width="3056" height="2464" alt="Inżynierka MarketPlace - ENG" src="https://github.com/user-attachments/assets/f834d7cc-fdd2-4e94-9303-d2860a812204" />

- **Users Section**
  - `Users` - account and login data (`id`, `email`, `rola`/`role`, `type`, `email_verified_at`, `password`, `remember_token`, `is_blocked`, `created_at`, `update_at`)
  - `Clients` - client data (`client_id`, `user_id`, first name, last name, address, `company_id`, phone number), `1:1` relation with `Users`
  - `Sellers` - seller data (`seller_id`, `user_id`, `company_id`, first name, last name, phone number), `1:1` relation with `Users`
  - `Employees` - employee data (`employee_id`, `user_id`, first name, last name, address, phone number), `1:1` relation with `Users`
  - `Company` - company data (`company_id`, name, address, `NIP`), linked to `Sellers`, `Clients`, and `Image_company`
  - `Image_company` - company-related graphics (`image_company_id`, `source`, `company_id`)
  - `Favorites` - client favorite products (`favorite_id`, `client_id`, `product_id`, `created_at`)
  - `Sellers_rating` - seller ratings and reviews (`rating_id`, `seller_id`, `user_id`, `rating`, `content`, `created_at`, `update_at`)
- **Products Section**
  - `Products` - catalog products (`product_id`, `seller_id`, `name`, `description`, `price`, `quantity`, `condition`, `category_id`, dimensions, weight, `created_at`, `update_at`)
  - `Main_categories` - main categories (`main_category_id`, `name`, `created_at`, `update_at`)
  - `Group_categories` - category groups (`group_category_id`, `main_category_id`, `name`, `created_at`, `update_at`)
  - `Categories` - categories assigned to products (`category_id`, `group_category_id`, `name`, `created_at`, `update_at`)
  - `Image_products` - product images (`image_product_id`, `product_id`, `image_name`, `path`, `image_proper_name`)
  - `Products_rating` - product ratings and reviews (`rating_id`, `product_id`, `user_id`, `rating`, `content`, `created_at`, `update_at`)
- **Shopping Cart Section**
  - `Shopping_sessions` - shopping sessions (`session_id` of type `uuid`, `user_id`, `created_at`, `update_at`)
  - `Basket` - shopping cart linked to session (`basket_id`, `session_id`, `end_date_basket`, `created_at`, `update_at`)
  - `Content_basket` - cart line items (`id`, `basket_id`, `product_id`, `quantity`, `price`)
- **Orders, Payments, and Shipping Section**
  - `Details_order` - main order data (`order_id`, `user_id`, recipient and address details, `total`, `delivery_type`, `payment_id`, `order_status`, `created_at`, `update_at`)
  - `Orders_seller` - order portion assigned to a seller (`order_seller_id`, `order_id`, `seller_id`, `total`, `status_order`, `created_at`, `update_at`)
  - `List_order_items` - items ordered within an order (`order_item_id`, `order_id`, `product_id`, `quantity`, `price`, `created_at`, `update_at`)
  - `Payments` - payment data (`payment_id`, `external_payment_id`, `payment_type`, `status`, `created_at`, `update_at`)
  - `Deliveries` - delivery/parcel details per order and seller (`delivery_id`, `order_id`, `user_id`, `seller_id`, `package_id`)
  - `Packages` - parcel and carrier definitions (`package_id`, dimensions, weight, volume, `company`, `price`, `package_type`, `size_category`, `create_at`, `update_at`)
  - `Shipping_addresses_list` - saved user shipping addresses (`shipping_address_id`, `user_id`, recipient details, address, `company_name`, `NIP`, `created_at`, `update_at`)
- **Loyalty Program Section**
  - `Conditions_for_awarding_points` - point-awarding rules (`id`, `seller_id`, `amount_divisor`, `points`, `start_date`, `end_date`)
  - `Points` - points assigned to a client at a given seller (`id`, `client_id`, `seller_id`, `points`)
  - `Prizes` - rewards/discounts (`prize_id`, `seller_id`, `name`, `min_points`, `type_discount`, `discount`, `start_date`, `end_date`)
  - `Prizes_used` - redeemed rewards (`prize_used_id`, `client_id`, `used_date`, `prize_id`)
- **Messages Section**
  - `Chats` - chats (`id`)
  - `Messages` - messages (`message_id`, `chat_id`, `sender_id`, `reciver_id`, `content`, `date_time_of_send`, `attachment_id`)
  - `Attachments` - message attachments (`attachment_id`, `name`, `proper_name`, `path`)
- **Archiving Section**
  - `Users_archive` - archived users (`user_archive_id`, `user_id`, `email`, `type_account`, `NIP`, `created_at`, `update_at`)
  - `Contact_archive` - archived contact and address data (`contact_id`, `user_id`, full name, phone, address, company name, `created_at`, `update_at`)
  - `Messages_archive` - archived messages (`message_archive_id`, `message_id`, `chat_id`, `sender_id`, `reciver_id`, `content`, `date_time_of_send`, `attachment_id`, `archive_date`)
  - `Attachments_archive` - archived attachments (`attachment_archive_id`, `attachment_id`, `name`, `proper_name`, `path`, `archive_date`)
  - `Products_archive` - archived products (`product_archive_id`, `product_id`, `user_id`, name, description, price, condition, category name, company name, `created_at`, `update_at`)
  - `Images_archive` - archived images (`image_proper_name`, `path`, `created_at`)
  - `Image_products_archive` - archived product images (`image_product_id`, `product_archive_id`, `image_proper_name`, `created_at`)
  - `Orders_archive` - archived orders (`order_archive_id`, `order_id`, `address_id`, `payment_id`, `total`, `status`, `archive_date`)
  - `Ordered_products_archive` - archived order line items (`ordered_product_id`, `product_archive_id`, `order_id`, `quantity`, `price`, `buying_date`)
  - `Shipping_address_archive` - archived shipping addresses (`address_id`, recipient details, address, company name)

---

## 🛠️ Technologies and Setup

### Tech Stack and Tools

- **Backend and Business Logic:** PHP 8.x, Laravel (MVC architecture, Eloquent ORM, Artisan CLI, Laravel Breeze for registration and authentication, Laravel Sanctum for API authorization)
- **Frontend and Client Communication:** JavaScript (ES6+), React, HTML5, CSS3, Axios (asynchronous HTTP requests to the REST API)
- **Database and Media Processing:** PostgreSQL (relational database with ACID transaction support), Intervention Image / GD (automatic conversion of uploaded product photos to `.webp`)
- **Online Payments:** OpenPayU SDK (PayU and BLIK online payment integration along with asynchronous `notifyUrl` webhook handling)
- **Testing and Developer Tools:** PHPUnit (API and database integration tests), Jest with `@testing-library/jest-dom` (React component unit tests), Postman (REST API endpoint verification), Ngrok (local server tunneling for payment webhook testing), Git, Composer, Visual Studio Code

### Local Installation and Setup

1. **Clone the repository and install PHP dependencies:**
   ```bash
   git clone <repository-url>
   cd tradenest
   composer install
   ```

2. **Prepare the `.env` configuration file and generate the application key:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. **Configure PostgreSQL database connection and PayU payment gateway credentials in `.env`:**
   ```env
   DB_CONNECTION=pgsql
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_DATABASE=tradenest
   DB_USERNAME=postgres
   DB_PASSWORD=your_password

   PAYU_POS_ID=your_pos_id
   PAYU_SIGNATURE_KEY=your_md5_key
   PAYU_OAUTH_CLIENT_ID=your_client_id
   PAYU_OAUTH_CLIENT_SECRET=your_client_secret
   ```

4. **Run migrations, seeders, and create the symbolic link to `storage` (required for serving product images and attachments):**
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```

5. **Install frontend dependencies and start the Vite/React development server:**
   ```bash
   npm install
   npm run dev
   ```

6. **Start the Laravel backend application server (in a separate terminal):**
   ```bash
   php artisan serve
   ```

### Running Tests

- **Backend integration tests (PHPUnit):**
  ```bash
  php artisan test
  ```

- **Frontend component unit tests (Jest):**
  ```bash
  npm test
  ```
