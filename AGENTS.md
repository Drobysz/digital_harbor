# Digital Harbor Laravel API — Agent Instructions

This file is intended for Codex or any coding agent working on the Laravel API part of the Digital Harbor project.

The repository is structured as a frontend/backend project:

```text
app/   # Next.js frontend project
api/   # Laravel API project
```

Work only inside the `api/` Laravel project unless explicitly instructed otherwise.

The Laravel project is API-only:

- no Blade frontend
- no Laravel views/resources UI
- frontend is implemented separately in Next.js
- Laravel API scaffolding is installed via `php artisan install:api`
- Laravel Sanctum should be used for API authentication

Follow the existing Laravel API style used in this project:

- create models
- create migrations
- create controllers under `App\Http\Controllers\Api`
- create form requests for validation
- create API resources for JSON output
- define routes in `routes/api.php`
- use `Route::apiResource(...)` where practical
- return JSON only
- use `Accept: application/json`
- use `$request->validated()`
- use `Model::query()->create($data)` for creation
- use resources for JSON responses
- use eager loading with `with(...)` and `load(...)`
- use `response()->noContent()` for delete responses
- do not return a response body with HTTP `204`
- do not generate Sanctum tokens inside resources
- create Sanctum tokens only in login/register logic

Recommended HTTP status codes:

```text
201 Created                 store/create
200 OK                      index/show/update
204 No Content              destroy
401 Unauthorized            invalid credentials or invalid token
403 Forbidden               authenticated user is not allowed to access resource
404 Not Found               missing resource
422 Unprocessable Content   validation or business rule error
```

---

## Project domain

Digital Harbor is an online store that sells shared-account subscriptions for digital services.

Examples of services:

- Netflix
- Spotify
- YouTube Premium
- ChatGPT Plus
- Canva
- other online platforms

A service can have multiple subscription types. Each subscription can have different prices depending on duration. A subscription can also have a list of key features.

A subscription account may require VPN access from a specific country, or it can be global/no VPN.

Users can:

- register
- login
- browse services/subscriptions/prices
- add items to basket
- create orders from basket
- receive account credentials from admins after the order is fulfilled

Admins can:

- manage users
- manage services
- manage subscriptions
- manage prices
- manage features
- manage orders
- mark orders as finished/disputed
- attach delivered account credentials to orders

---

## Authentication and users

Use the default Laravel users migration as much as possible.

Users should have roles:

```text
user
admin
```

Add a `role` column to `users`:

```php
$table->string('role')->default('user');
```

Default user fields:

```text
id
name
email
password
email_verified_at
remember_token
role
created_at
updated_at
```

Use Laravel Sanctum.

Auth endpoints:

```text
POST /api/register
POST /api/login
POST /api/logout
```

Register request fields:

```text
name
email
password
password_confirmation
```

Login request fields:

```text
email
password
```

Password checking must be done like this:

```php
Hash::check($data['password'], $user->password)
```

Do not hash the plain password from the request before `Hash::check()`.

Correct:

```php
Hash::check($plainPassword, $hashedPasswordFromDatabase);
```

Incorrect:

```php
Hash::check(Hash::make($plainPassword), $hashedPasswordFromDatabase);
```

After successful login/register, return a Sanctum token:

```php
$token = $user->createToken('token')->plainTextToken;
```

The frontend sends the token like this:

```http
Authorization: Bearer TOKEN
```

In Insomnia:

```text
Auth Type: Bearer Token
Token: 1|your_token_here
Prefix: Bearer
```

The full token must be used, including the part before the pipe symbol:

```text
1|xxxxxxxxxxxxxxxxxxxxxxxx
```

---

## Database schema

Create migrations for these tables:

```text
users
services
images
subscriptions
prices
features
baskets
orders
ordered_items
accounts
```

Use Laravel plural table naming conventions.

---

## users

Use Laravel default users migration and add `role`.

Fields:

```text
id
name
email
password
email_verified_at
remember_token
role
created_at
updated_at
```

Role validation:

```text
role in user,admin
```

Relationships:

```text
User hasMany Basket
User hasMany Order
```

---

## services

Fields:

```text
id
name
description
tag
created_at
updated_at
```

Relationships:

```text
Service hasMany Subscription
Service hasMany Image
```

A service has one logo stored in S3 and multiple illustrations stored in S3.

---

## images

The `images` table stores service illustration metadata.

Fields:

```text
id
image_name
service_id
created_at
updated_at
```

Notes:

- `image_name` should store the full S3 key/path, for example:

```text
illustrations/1/example-image.png
```

Relationships:

```text
Image belongsTo Service
```

Foreign key:

```php
$table->foreignId('service_id')
    ->constrained('services')
    ->cascadeOnDelete();
```

---

## subscriptions

Fields:

```text
id
name
service_id
VPN
account_type
created_at
updated_at
```

Notes:

- `VPN` means whether the account requires a VPN country or global/no VPN access.
- Use a string field for `VPN`.
- Example values:

```text
global
usa
turkey
argentina
none
```

- `account_type` is a string.
- Example values:

```text
shared
private
family
```

Relationships:

```text
Subscription belongsTo Service
Subscription hasMany Price
Subscription hasMany Feature
```

Foreign key:

```php
$table->foreignId('service_id')
    ->constrained('services')
    ->cascadeOnDelete();
```

---

## prices

Fields:

```text
id
subscription_id
duration
price
created_at
updated_at
```

Notes:

- `duration` can be a string, for example:

```text
1 month
3 months
6 months
12 months
```

- `price` should be decimal.

Relationships:

```text
Price belongsTo Subscription
Price hasMany Basket
Price hasMany OrderedItem
```

Foreign key:

```php
$table->foreignId('subscription_id')
    ->constrained('subscriptions')
    ->cascadeOnDelete();
```

---

## features

Fields:

```text
id
title
description
subscription_id
created_at
updated_at
```

Relationships:

```text
Feature belongsTo Subscription
```

Foreign key:

```php
$table->foreignId('subscription_id')
    ->constrained('subscriptions')
    ->cascadeOnDelete();
```

---

## baskets

Fields:

```text
id
price_id
user_id
quantity
created_at
updated_at
```

Relationships:

```text
Basket belongsTo User
Basket belongsTo Price
```

Business rules:

- maximum quantity is `5` per `price_id` per user
- add a unique index for `user_id + price_id`
- if the same user adds the same `price_id` again, update the quantity instead of creating a duplicate row
- never allow quantity to exceed `5`
- do not trust `user_id` from the request; use `$request->user()->id`

Foreign keys:

```php
$table->foreignId('user_id')
    ->constrained('users')
    ->cascadeOnDelete();

$table->foreignId('price_id')
    ->constrained('prices')
    ->cascadeOnDelete();

$table->unique(['user_id', 'price_id']);
```

---

## orders

Fields:

```text
id
order_num
user_id
status
created_at
updated_at
```

Relationships:

```text
Order belongsTo User
Order hasMany OrderedItem
Order hasMany Account
```

Order statuses:

```text
pending
finished
disputed
```

Rules:

- `order_num` must be unique
- generate `order_num` automatically when creating an order
- new orders should default to `pending`
- orders are created from the authenticated user's basket
- creating an order copies basket items to `ordered_items`
- after a successful order is created, clear the user's basket
- use a DB transaction for order creation

Foreign key:

```php
$table->foreignId('user_id')
    ->constrained('users')
    ->cascadeOnDelete();
```

Suggested order number generation:

```php
$orderNum = 'ORD-' . now()->format('YmdHis') . '-' . random_int(1000, 9999);
```

---

## ordered_items

Fields:

```text
id
price_id
order_id
quantity
created_at
updated_at
```

Relationships:

```text
OrderedItem belongsTo Price
OrderedItem belongsTo Order
```

Foreign keys:

```php
$table->foreignId('price_id')
    ->constrained('prices')
    ->cascadeOnDelete();

$table->foreignId('order_id')
    ->constrained('orders')
    ->cascadeOnDelete();
```

---

## accounts

Accounts are delivered by admins after an order is created or when an order is fulfilled.

The `accounts` table stores sent/delivered account credentials for an order.

Fields:

```text
id
email
password
link
profile
pin_code
order_id
created_at
updated_at
```

All account credential fields can be nullable:

```php
$table->string('email')->nullable();
$table->string('password')->nullable();
$table->string('link')->nullable();
$table->string('profile')->nullable();
$table->string('pin_code')->nullable();
```

Foreign key:

```php
$table->foreignId('order_id')
    ->constrained('orders')
    ->cascadeOnDelete();
```

Relationships:

```text
Account belongsTo Order
Order hasMany Account
```

Business behavior:

- admins can attach one or more accounts to an order
- an order can have many delivered accounts
- accounts are sent when an admin fulfills/completes an order
- account fields are nullable because not every service needs all credential fields

---

## Models

Create these models:

```text
Service
Image
Subscription
Price
Feature
Basket
Order
OrderedItem
Account
```

User already exists.

Use `$fillable` arrays.

Use relationship return types where appropriate:

```php
BelongsTo
HasMany
```

Expected relationships:

### User

```php
public function baskets(): HasMany
public function orders(): HasMany
```

### Service

```php
public function subscriptions(): HasMany
public function images(): HasMany
```

### Image

```php
public function service(): BelongsTo
```

### Subscription

```php
public function service(): BelongsTo
public function prices(): HasMany
public function features(): HasMany
```

### Price

```php
public function subscription(): BelongsTo
public function baskets(): HasMany
public function orderedItems(): HasMany
```

### Feature

```php
public function subscription(): BelongsTo
```

### Basket

```php
public function user(): BelongsTo
public function price(): BelongsTo
```

### Order

```php
public function user(): BelongsTo
public function orderedItems(): HasMany
public function accounts(): HasMany
```

### OrderedItem

```php
public function order(): BelongsTo
public function price(): BelongsTo
```

### Account

```php
public function order(): BelongsTo
```

---

## S3 storage

The project uses an S3 bucket:

```text
digital_harbor
```

Folders:

```text
logo/
illustrations/
```

Logo files:

```text
logo/{service_id}/logo.{extension}
```

Illustration files:

```text
illustrations/{service_id}/{filename}
```

When creating a service, the request should accept:

```text
logo: one image file
illustrations[]: multiple image files
```

Use `multipart/form-data`.

Validation:

```php
'logo' => ['required', 'image', 'max:10240'],
'illustrations' => ['sometimes', 'array'],
'illustrations.*' => ['image', 'max:10240'],
```

When updating a service:

- `logo` is optional
- `illustrations` is optional
- if a new logo is uploaded, delete the old `logo/{service_id}` directory and upload the new logo
- for illustrations, append new images unless a separate delete endpoint is implemented

Use `Storage::disk('s3')`.

Do not hardcode AWS credentials or tokens.

Required package:

```bash
composer require league/flysystem-aws-s3-v3 "^3.0"
```

Expected `.env` placeholders:

```env
FILESYSTEM_DISK=s3

AWS_ACCESS_KEY_ID=your_access_key
AWS_SECRET_ACCESS_KEY=your_secret_key
AWS_DEFAULT_REGION=your_region
AWS_BUCKET=digital_harbor
AWS_USE_PATH_STYLE_ENDPOINT=true
```

After changing `.env`:

```bash
php artisan optimize:clear
php artisan config:clear
```

Test S3 in Tinker:

```php
Storage::disk('s3')->put('test.txt', 'hello');
Storage::disk('s3')->files('');
```

Expected:

```php
true
[
    "test.txt"
]
```

---

## Email notifications

Add email functionality for order events.

Required behavior:

1. When an order is created:
   - send an email to the user confirming that the order was created
   - include order number, status, and ordered items summary

2. When an order is fulfilled/completed by an admin:
   - send an email to the user with delivered account credentials
   - include order number
   - include accounts data submitted by admin

Use Laravel Mailables or Notifications.

Suggested classes:

```text
OrderCreatedMail
OrderCompletedMail
```

or notifications:

```text
OrderCreatedNotification
OrderCompletedNotification
```

Use mail configuration from `.env`.

Do not hardcode SMTP credentials.

If mail transport is not configured, keep the code structured correctly and allow Laravel's default mail testing/logging configuration to be used.

Recommended local `.env` for development:

```env
MAIL_MAILER=log
```

This allows emails to be written to logs during local development.

Order creation flow should call something like:

```php
Mail::to($user->email)->send(new OrderCreatedMail($order));
```

Order completion flow should call something like:

```php
Mail::to($order->user->email)->send(new OrderCompletedMail($order));
```

Only send account credentials after they are stored successfully.

Use DB transactions where appropriate.

---

## API Resources

Create resources:

```text
UserResource
ServiceResource
ImageResource
SubscriptionResource
PriceResource
FeatureResource
BasketResource
OrderResource
OrderedItemResource
AccountResource
```

Resource style:

- explicitly return fields
- do not return hidden/sensitive fields unless the endpoint is specifically for delivered account data
- use `whenLoaded(...)`
- nested relationships should be included when eager-loaded
- do not generate Sanctum tokens inside resources

### UserResource

Return:

```text
id
name
email
role
created_at
```

Do not return password.

### ServiceResource

Return:

```text
id
name
description
tag
logo_url
illustrations
subscriptions
created_at
updated_at
```

`logo_url` should be generated from S3.

`illustrations` should use:

```php
ImageResource::collection($this->whenLoaded('images'))
```

`subscriptions` should use:

```php
SubscriptionResource::collection($this->whenLoaded('subscriptions'))
```

### ImageResource

Return:

```text
id
image_name
image_url
service_id
created_at
updated_at
```

If `image_name` stores the full S3 path, generate URL like:

```php
Storage::disk('s3')->url($this->image_name)
```

### SubscriptionResource

Return:

```text
id
name
service_id
VPN
account_type
features
prices
created_at
updated_at
```

### PriceResource

Return:

```text
id
subscription_id
duration
price
created_at
updated_at
```

### FeatureResource

Return:

```text
id
subscription_id
title
description
created_at
updated_at
```

### BasketResource

Return:

```text
id
user
price
quantity
created_at
updated_at
```

### OrderResource

Return:

```text
id
order_num
user
status
ordered_items
accounts
created_at
updated_at
```

### OrderedItemResource

Return:

```text
id
order_id
price
quantity
created_at
updated_at
```

### AccountResource

Return:

```text
id
order_id
email
password
link
profile
pin_code
created_at
updated_at
```

Note: `AccountResource` contains sensitive delivered credentials. Use it only in authenticated contexts. Do not expose accounts publicly.

---

## Form requests

Create form requests where useful:

```text
StoreUserRequest
UpdateUserRequest
LoginUserRequest

StoreServiceRequest
UpdateServiceRequest

StoreSubscriptionRequest
UpdateSubscriptionRequest

StorePriceRequest
UpdatePriceRequest

StoreFeatureRequest
UpdateFeatureRequest

StoreBasketRequest
UpdateBasketRequest

StoreOrderRequest
UpdateOrderRequest
CompleteOrderRequest
```

Use:

```php
public function authorize(): bool
{
    return true;
}
```

### StoreServiceRequest

```php
return [
    'name' => ['required', 'string', 'max:255'],
    'description' => ['required', 'string'],
    'tag' => ['required', 'string', 'max:255'],

    'logo' => ['required', 'image', 'max:10240'],
    'illustrations' => ['sometimes', 'array'],
    'illustrations.*' => ['image', 'max:10240'],
];
```

### UpdateServiceRequest

```php
return [
    'name' => ['sometimes', 'string', 'max:255'],
    'description' => ['sometimes', 'string'],
    'tag' => ['sometimes', 'string', 'max:255'],

    'logo' => ['sometimes', 'image', 'max:10240'],
    'illustrations' => ['sometimes', 'array'],
    'illustrations.*' => ['image', 'max:10240'],
];
```

### StoreSubscriptionRequest

```php
return [
    'name' => ['required', 'string', 'max:255'],
    'service_id' => ['required', 'exists:services,id'],
    'VPN' => ['required', 'string', 'max:255'],
    'account_type' => ['required', 'string', 'max:255'],
];
```

### StorePriceRequest

```php
return [
    'subscription_id' => ['required', 'exists:subscriptions,id'],
    'duration' => ['required', 'string', 'max:255'],
    'price' => ['required', 'numeric', 'min:0'],
];
```

### StoreFeatureRequest

```php
return [
    'subscription_id' => ['required', 'exists:subscriptions,id'],
    'title' => ['required', 'string', 'max:255'],
    'description' => ['required', 'string'],
];
```

### StoreBasketRequest

```php
return [
    'price_id' => ['required', 'exists:prices,id'],
    'quantity' => ['required', 'integer', 'min:1', 'max:5'],
];
```

Do not accept `user_id` from the request for basket actions. Use:

```php
$request->user()->id
```

### StoreOrderRequest

Orders are created from the authenticated user's basket.

Do not require the user to send ordered items manually.

Rules can be empty unless optional fields are added:

```php
return [];
```

### UpdateOrderRequest

For ordinary order updates:

```php
return [
    'status' => ['sometimes', 'in:pending,finished,disputed'],
];
```

### CompleteOrderRequest

This request is used by admins to fulfill/complete an order and attach delivered accounts.

Expected request body:

```json
{
  "accounts": [
    {
      "email": "shared-login@example.com",
      "password": "secret123",
      "link": "https://service.example.com/login",
      "profile": "Profile 1",
      "pin_code": "1234"
    }
  ]
}
```

Validation:

```php
return [
    'accounts' => ['required', 'array', 'min:1'],
    'accounts.*.email' => ['nullable', 'string', 'max:255'],
    'accounts.*.password' => ['nullable', 'string', 'max:255'],
    'accounts.*.link' => ['nullable', 'string', 'max:2048'],
    'accounts.*.profile' => ['nullable', 'string', 'max:255'],
    'accounts.*.pin_code' => ['nullable', 'string', 'max:255'],
];
```

---

## Controllers

Create API controllers under:

```text
App\Http\Controllers\Api
```

Controllers:

```text
UserController
ServiceController
SubscriptionController
PriceController
FeatureController
BasketController
OrderController
```

`UserController` should handle:

- register
- login
- logout
- users CRUD

---

## routes/api.php

Update `routes/api.php`.

Recommended structure:

```php
<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\{
    UserController,
    ServiceController,
    SubscriptionController,
    PriceController,
    FeatureController,
    BasketController,
    OrderController,
};

Route::post('/register', [UserController::class, 'store']);
Route::post('/login', [UserController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [UserController::class, 'logout']);

    Route::apiResource('users', UserController::class)->except(['store']);

    Route::apiResource('services', ServiceController::class);
    Route::apiResource('subscriptions', SubscriptionController::class);
    Route::apiResource('prices', PriceController::class);
    Route::apiResource('features', FeatureController::class);

    Route::apiResource('basket', BasketController::class)
        ->only(['index', 'store', 'update', 'destroy']);

    Route::apiResource('orders', OrderController::class);

    Route::post('/orders/{order}/complete', [OrderController::class, 'complete']);
});

Route::fallback(function () {
    return response()->json(['message' => 'Not found'], 404);
});
```

Notes:

- `/api/register` uses `UserController@store`
- `Route::apiResource('users', UserController::class)->except(['store'])` prevents duplicate POST `/users` registration if not needed
- all main CRUD routes are protected by Sanctum
- if public catalog is desired later, `services`, `subscriptions`, and `prices` index/show can be moved outside auth middleware
- `/api/orders/{order}/complete` is used by admins to fulfill an order and attach delivered accounts

---

## Controller behavior

### UserController

`store(StoreUserRequest $request)`:

- validate request
- create user
- return user resource and token
- default role should be `user`, unless admin is manually created/seeding is used

`login(LoginUserRequest $request)`:

- validate email/password
- find user by email
- use `Hash::check(...)`
- return `401` on invalid credentials
- create Sanctum token
- return user resource and token

`logout(Request $request)`:

```php
$request->user()->currentAccessToken()->delete();
return response()->noContent();
```

`index()`:

- preferably admin-only
- return users collection

`show(User $user)`:

- preferably admin-only or current user

`update(UpdateUserRequest $request, User $user)`:

- update user
- validate role if role can be updated

`destroy(User $user)`:

- delete user
- return `204`

---

### ServiceController

`index()`:

Eager load:

```php
Service::with(['images', 'subscriptions.prices', 'subscriptions.features'])->get();
```

`show(Service $service)`:

```php
$service->load(['images', 'subscriptions.prices', 'subscriptions.features']);
```

`store(StoreServiceRequest $request)`:

- validate data
- remove `logo` and `illustrations` from `$data` before creating service
- create service
- upload logo to:

```text
logo/{service_id}/logo.{extension}
```

- upload illustrations to:

```text
illustrations/{service_id}/{filename}
```

- create `images` rows for illustrations
- load relationships
- return `ServiceResource` with `201`

Example logic:

```php
$data = $request->validated();
$illustrations = $request->file('illustrations', []);

unset($data['logo'], $data['illustrations']);

$service = Service::query()->create($data);

if ($request->hasFile('logo')) {
    $file = $request->file('logo');

    Storage::disk('s3')->putFileAs(
        "logo/{$service->id}",
        $file,
        'logo.' . $file->getClientOriginalExtension()
    );
}

foreach ($illustrations as $image) {
    $path = Storage::disk('s3')->putFile(
        "illustrations/{$service->id}",
        $image
    );

    $service->images()->create([
        'image_name' => $path,
    ]);
}

$service->load(['images', 'subscriptions.prices', 'subscriptions.features']);

return (new ServiceResource($service))
    ->response()
    ->setStatusCode(201);
```

`update(UpdateServiceRequest $request, Service $service)`:

- validate data
- remove file fields before `$service->update($data)`
- if logo uploaded:
  - delete `logo/{service_id}`
  - upload new logo
- if illustrations uploaded:
  - upload new illustration files
  - create `images` rows
- load relationships
- return `ServiceResource` with `200`

`destroy(Service $service)`:

- delete S3 directories:

```text
logo/{service_id}
illustrations/{service_id}
```

- delete service
- return `response()->noContent()`

---

### SubscriptionController

`index()`:

- eager load `service`, `prices`, `features`

`show(Subscription $subscription)`:

- load `service`, `prices`, `features`

`store(StoreSubscriptionRequest $request)`:

- create subscription
- return `SubscriptionResource` with `201`

`update(UpdateSubscriptionRequest $request, Subscription $subscription)`:

- update subscription
- return `SubscriptionResource` with `200`

`destroy(Subscription $subscription)`:

- delete subscription
- return `204`

---

### PriceController

CRUD for prices.

Eager load subscription where useful.

---

### FeatureController

CRUD for features.

Eager load subscription where useful.

---

### BasketController

`index()`:

- show authenticated user's basket
- eager load:

```php
price.subscription.service
```

`store(StoreBasketRequest $request)`:

- use authenticated user
- find existing basket row by `user_id + price_id`
- if exists, increase quantity but max `5`
- if quantity would exceed `5`, return validation error `422`
- if not exists, create
- return `BasketResource` with `201` for create or `200` for update

`update(UpdateBasketRequest $request, Basket $basket)`:

- ensure basket belongs to authenticated user unless admin
- update quantity
- max `5`
- return `200`

`destroy(Basket $basket)`:

- ensure basket belongs to authenticated user unless admin
- delete
- return `204`

---

### OrderController

`index()`:

- if authenticated user is admin, return all orders
- if authenticated user is normal user, return only their orders
- eager load:

```php
user
orderedItems.price.subscription.service
accounts
```

`store(StoreOrderRequest $request)`:

- create order from authenticated user's basket
- use DB transaction
- if basket is empty, return `422`
- create order:

```text
status = pending
order_num = generated unique order number
user_id = authenticated user id
```

- create ordered_items from basket
- clear basket
- send order-created email to user
- return `OrderResource` with `201`

`show(Order $order)`:

- admin can view any order
- normal user can only view their own order
- load:

```php
user
orderedItems.price.subscription.service
accounts
```

`update(UpdateOrderRequest $request, Order $order)`:

- update status only
- validate status in `pending,finished,disputed`
- return `200`

`complete(CompleteOrderRequest $request, Order $order)`:

This endpoint is used by admins to fulfill an order and send accounts.

Endpoint:

```text
POST /api/orders/{order}/complete
```

Request body:

```json
{
  "accounts": [
    {
      "email": "shared-account@example.com",
      "password": "secret123",
      "link": "https://service.example.com/login",
      "profile": "Profile 1",
      "pin_code": "1234"
    },
    {
      "email": "another-account@example.com",
      "password": "secret456",
      "link": "https://service.example.com/login",
      "profile": "Profile 2",
      "pin_code": null
    }
  ]
}
```

Behavior:

- authorize as admin
- validate accounts array
- create account rows related to the order
- update order status to `finished`
- send order-completed email to user with account credentials
- use DB transaction
- return `OrderResource` with accounts loaded and status `200`

Suggested logic:

```php
public function complete(CompleteOrderRequest $request, Order $order)
{
    $data = $request->validated();

    DB::transaction(function () use ($order, $data) {
        $order->accounts()->createMany($data['accounts']);

        $order->update([
            'status' => 'finished',
        ]);

        $order->load(['user', 'orderedItems.price.subscription.service', 'accounts']);

        Mail::to($order->user->email)->send(new OrderCompletedMail($order));
    });

    $order->load(['user', 'orderedItems.price.subscription.service', 'accounts']);

    return (new OrderResource($order))
        ->response()
        ->setStatusCode(200);
}
```

`destroy(Order $order)`:

- admin can delete any order
- normal user should not delete orders unless explicitly allowed
- return `204`

---

## Admin authorization

Add simple role checks where needed.

A helper method can be used in controllers:

```php
private function ensureAdmin(Request $request): void
{
    abort_unless($request->user()?->role === 'admin', 403);
}
```

Admin-only actions should include:

- managing users
- creating/updating/deleting services
- creating/updating/deleting subscriptions
- creating/updating/deleting prices
- creating/updating/deleting features
- updating order status
- completing orders with account credentials

Normal users should be able to:

- view services/catalog if public routes are chosen
- manage their own basket
- create orders from their own basket
- view their own orders

---

## OpenAPI documentation

Create an OpenAPI file in the Laravel API project root:

```text
api/openapi.yaml
```

The OpenAPI spec should document all API endpoints, including:

```text
POST   /api/register
POST   /api/login
POST   /api/logout

GET    /api/users
GET    /api/users/{user}
PUT    /api/users/{user}
PATCH  /api/users/{user}
DELETE /api/users/{user}

GET    /api/services
POST   /api/services
GET    /api/services/{service}
PUT    /api/services/{service}
PATCH  /api/services/{service}
DELETE /api/services/{service}

GET    /api/subscriptions
POST   /api/subscriptions
GET    /api/subscriptions/{subscription}
PUT    /api/subscriptions/{subscription}
PATCH  /api/subscriptions/{subscription}
DELETE /api/subscriptions/{subscription}

GET    /api/prices
POST   /api/prices
GET    /api/prices/{price}
PUT    /api/prices/{price}
PATCH  /api/prices/{price}
DELETE /api/prices/{price}

GET    /api/features
POST   /api/features
GET    /api/features/{feature}
PUT    /api/features/{feature}
PATCH  /api/features/{feature}
DELETE /api/features/{feature}

GET    /api/basket
POST   /api/basket
PUT    /api/basket/{basket}
PATCH  /api/basket/{basket}
DELETE /api/basket/{basket}

GET    /api/orders
POST   /api/orders
GET    /api/orders/{order}
PUT    /api/orders/{order}
PATCH  /api/orders/{order}
DELETE /api/orders/{order}
POST   /api/orders/{order}/complete
```

The OpenAPI document should include:

- OpenAPI version `3.0.3` or newer
- server URL: `http://localhost:8000`
- bearer token security scheme
- request schemas
- response schemas
- validation error response schema
- auth error response schema
- multipart form request for service creation/update with `logo` and `illustrations[]`
- complete order request schema with `accounts` array

Security scheme example:

```yaml
components:
  securitySchemes:
    bearerAuth:
      type: http
      scheme: bearer
      bearerFormat: Sanctum
```

Protected routes should include:

```yaml
security:
  - bearerAuth: []
```

---

## Testing examples

### Register

```bash
curl -i -X POST http://localhost:8000/api/register \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Admin",
    "email": "admin@example.com",
    "password": "password123",
    "password_confirmation": "password123"
  }'
```

### Login

```bash
curl -i -X POST http://localhost:8000/api/login \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{
    "email": "admin@example.com",
    "password": "password123"
  }'
```

### Create service with logo and illustrations

```bash
curl -i -X POST http://localhost:8000/api/services \
  -H "Accept: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN_HERE" \
  -F "name=Netflix" \
  -F "description=Shared Netflix premium account subscription." \
  -F "tag=streaming" \
  -F "logo=@/path/to/netflix-logo.png" \
  -F "illustrations[]=@/path/to/netflix-1.png" \
  -F "illustrations[]=@/path/to/netflix-2.png"
```

### Create subscription

```bash
curl -i -X POST http://localhost:8000/api/subscriptions \
  -H "Accept: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN_HERE" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Premium Shared",
    "service_id": 1,
    "VPN": "global",
    "account_type": "shared"
  }'
```

### Create price

```bash
curl -i -X POST http://localhost:8000/api/prices \
  -H "Accept: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN_HERE" \
  -H "Content-Type: application/json" \
  -d '{
    "subscription_id": 1,
    "duration": "1 month",
    "price": 9.99
  }'
```

### Create feature

```bash
curl -i -X POST http://localhost:8000/api/features \
  -H "Accept: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN_HERE" \
  -H "Content-Type: application/json" \
  -d '{
    "subscription_id": 1,
    "title": "4K Streaming",
    "description": "Watch content in Ultra HD where available."
  }'
```

### Add to basket

```bash
curl -i -X POST http://localhost:8000/api/basket \
  -H "Accept: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN_HERE" \
  -H "Content-Type: application/json" \
  -d '{
    "price_id": 1,
    "quantity": 2
  }'
```

### Create order from basket

```bash
curl -i -X POST http://localhost:8000/api/orders \
  -H "Accept: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"
```

### Complete order with delivered accounts

```bash
curl -i -X POST http://localhost:8000/api/orders/1/complete \
  -H "Accept: application/json" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN_HERE" \
  -H "Content-Type: application/json" \
  -d '{
    "accounts": [
      {
        "email": "shared-login@example.com",
        "password": "secret123",
        "link": "https://service.example.com/login",
        "profile": "Profile 1",
        "pin_code": "1234"
      },
      {
        "email": "backup-login@example.com",
        "password": "secret456",
        "link": "https://service.example.com/login",
        "profile": null,
        "pin_code": null
      }
    ]
  }'
```

---

## Common debugging commands

List routes:

```bash
php artisan route:list
```

List specific route group:

```bash
php artisan route:list --path=api/services
php artisan route:list --path=api/orders
```

Clear Laravel cache:

```bash
php artisan optimize:clear
php artisan route:clear
php artisan config:clear
```

Restart server:

```bash
php artisan serve
```

Test a protected route with missing fields:

```bash
curl -i -X POST http://localhost:8000/api/services \
  -H "Accept: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"
```

If the route and token are valid but required fields are missing, Laravel should return:

```text
422 Unprocessable Content
```

---

## Final requirements

After implementation:

1. Run migrations successfully.
2. Make sure all models, controllers, requests, and resources are created.
3. Make sure routes are visible with:

```bash
php artisan route:list
```

4. Make sure all controllers return JSON resources.
5. Make sure all protected routes require Sanctum Bearer token.
6. Make sure registration/login/logout works.
7. Make sure users have roles: `user` and `admin`.
8. Make sure service creation works with multipart image uploads:
   - one `logo`
   - many `illustrations[]`
9. Make sure S3 paths follow:

```text
logo/{service_id}/logo.{extension}
illustrations/{service_id}/{filename}
```

10. Make sure basket max quantity rule works: max `5` per `price_id` per user.
11. Make sure order creation copies basket items into `ordered_items` and clears basket.
12. Make sure order creation sends an order-created email.
13. Make sure order completion accepts an `accounts` array.
14. Make sure order completion stores delivered accounts, sets order status to `finished`, and sends an email with account credentials.
15. Make sure destroy methods return `204 No Content`.
16. Make sure no AWS credentials, tokens, SMTP credentials, or secrets are hardcoded.
17. Create `api/openapi.yaml` documenting the full API.
18. Make sure `openapi.yaml` includes auth, schemas, multipart service upload, basket, orders, and complete-order accounts request.
