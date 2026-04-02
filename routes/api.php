<?php

use App\Http\Controllers\AdminAgentController;
use App\Http\Controllers\AdminCarBookingController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminLinkedDevicesController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomerLinkedDevicesController;
use App\Http\Controllers\AgentController;
use App\Http\Controllers\AgentLinkedDevicesController;
use App\Http\Controllers\HotelCategoryController;
use App\Http\Controllers\HotelBusinessController;
use App\Http\Controllers\HotelBusinessLinkedDevicesController;
use App\Http\Controllers\HotelBusinessDashboardController;
use App\Http\Controllers\HotelBusinessReservationController;
use App\Http\Controllers\AdminHotelBusinessController;
use App\Http\Controllers\AdminCarBusinessController;
use App\Http\Controllers\AdminCustomerController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminEmailController;
use App\Http\Controllers\AdminHotelBookingController;
use App\Http\Controllers\adminNotificationsController;
use App\Http\Controllers\AdminTourPackageController;
use App\Http\Controllers\CarBusinessAccountController;
use App\Http\Controllers\CarBusinessController;
use App\Http\Controllers\CarBusinessLinkedDevicesController;
use App\Http\Controllers\CarBusinessPoliciesController;
use App\Http\Controllers\CarBusinessBookingController;
use App\Http\Controllers\CarBusinessDashboardController;
use App\Http\Controllers\CarBusinessAllocationController;
use App\Http\Controllers\HotelController;
use App\Http\Controllers\HotelLayoutController;
use App\Http\Controllers\HotelLayoutPhotoController;
use App\Http\Controllers\HotelAvailabilityController;
use App\Http\Controllers\HotelFacilitiesController;
use App\Http\Controllers\HotelAmenitiesController;
use App\Http\Controllers\HotelPhotoController;
use App\Http\Controllers\HotelPoliciesController;
use App\Http\Controllers\HotelPaymentsController;
use App\Http\Controllers\HotelBookingController;
use App\Http\Controllers\HotelReviewController;
use App\Http\Controllers\HotelAccountMenuController;
use App\Http\Controllers\CustomerReviewController;
use App\Http\Controllers\BlogCategoryController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\EmailSubscriptionsController;
use App\Http\Controllers\CronjobController;
use App\Http\Controllers\AirlinePartnersController;
use App\Http\Controllers\FlightBookingController;
use App\Http\Controllers\FlightPaymentController;
use App\Http\Controllers\CarBrandsController;
use App\Http\Controllers\CarBusinessFleetPhotoController;
use App\Http\Controllers\HomepageController;
use App\Http\Controllers\FeaturedCityController;
use App\Http\Controllers\CitiesController;
use App\Http\Controllers\JobCategoriesController;
use App\Http\Controllers\JobController;
use App\Http\Controllers\tourPackageController;
use App\Http\Controllers\mailchimpController;
use App\Http\Controllers\BookingDotComController;
use App\Http\Controllers\CurrencyController;
use App\Http\Controllers\PriceCalculationController;
use App\Http\Controllers\WithdrawController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

// Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
//     return $request->user();
// });



Route::post('/admin/login', [AdminController::class, 'login'])->name('admin--login');
Route::post('/admin/store', [AdminController::class, 'store']);
Route::get('/admin/verify', [AdminController::class, 'verifyAdmin']);
Route::post('admin-email/contact-us', [AdminEmailController::class, 'contactUs']);

Route::post('/hotel-business/store', [HotelBusinessController::class, 'store'])->name('hotel-business--store');
Route::post('/hotel-business/login', [HotelBusinessController::class, 'login'])->name('hotel-business--login');
Route::post('/hotel-business/email-verification/resend', [HotelBusinessController::class, 'emailVerificationResend'])->name('hotel-business--email-verification-resend');
Route::post('/hotel-business/email-verification/verify', [HotelBusinessController::class, 'emailVerificationVerify'])->name('hotel-business--email-verification-verify');
Route::post('/hotel-business/forgot-password/request', [HotelBusinessController::class, 'forgotPasswordRequest'])->name('hotel-business--forgot-password-request');
Route::post('/hotel-business/forgot-password/submit', [HotelBusinessController::class, 'forgotPasswordSubmit'])->name('hotel-business--forgot-password-submit');

Route::post('/hotel/show', [HotelController::class, 'show'])->name('hotel--show');
Route::post('/hotel/selected-layout', [HotelController::class, 'selectedLayout'])->name('hotel--selected-layout');
Route::post('/hotel/list-property', [HotelController::class, 'listProperty'])->name('hotel--list-property');
Route::post('/hotel/filters/star-rating', [HotelController::class, 'filtersStarRating'])->name('hotel--filters-star-rating');
Route::post('/hotel/filters/region', [HotelController::class, 'filtersRegion'])->name('hotel--filters-region');
Route::post('/hotel/filters/review', [HotelController::class, 'filtersReview'])->name('hotel--filters-review');
Route::post('/hotel/detail', [HotelController::class, 'detail'])->name('hotel--detail');
Route::post('/hotel/detail-review', [HotelController::class, 'hotelDetailReview'])->name('hotel--detail-review');

Route::post('/car-business/store', [CarBusinessAccountController::class, 'store'])->name('car-business--store');
Route::post('/car-business/store-v2', [CarBusinessAccountController::class, 'storeV2'])->name('car-business--store-v2');
Route::post('/car-business/show', [CarBusinessAccountController::class, 'show'])->name('car-business--show');
Route::post('/car-business/login', [CarBusinessAccountController::class, 'login'])->name('car-business--login');
Route::post('/car-business/email-verification/resend', [CarBusinessAccountController::class, 'emailVerificationResend'])->name('car-business--email-verification-resend');
Route::post('/car-business/email-verification/verify', [CarBusinessAccountController::class, 'emailVerificationVerify'])->name('car-business--email-verification-verify');
Route::post('/car-business/forgot-password/request', [CarBusinessAccountController::class, 'forgotPasswordRequest'])->name('car-business--forgot-password-request');
Route::post('/car-business/forgot-password/submit', [CarBusinessAccountController::class, 'forgotPasswordSubmit'])->name('car-business--forgot-password-submit');

Route::post('/car-business-booking/show', [CarBusinessBookingController::class, 'show'])->name('car-business-booking--show');
Route::post('/car-business-booking/filters', [CarBusinessBookingController::class, 'filters'])->name('car-business-booking--filters');

Route::post('/customer/store', [CustomerController::class, 'store'])->name('customer--store');
Route::post('/customer/login', [CustomerController::class, 'login'])->name('customer--login');
Route::post('/customer/social-login', [CustomerController::class, 'socialLogin'])->name('customer--social-login');
Route::post('/customer/phone-login-request', [CustomerController::class, 'phoneLoginRequest'])->name('customer--phone-login-request');
Route::post('/customer/phone-login-verify', [CustomerController::class, 'phoneLoginVerify'])->name('customer--phone-login-verify');
Route::post('/customer/email-verification/resend', [CustomerController::class, 'emailVerificationResend'])->name('customer--email-verification-resend');
Route::post('/customer/email-verification/verify', [CustomerController::class, 'emailVerificationVerify'])->name('customer--email-verification-verify');
Route::post('/customer/forgot-password/request', [CustomerController::class, 'forgotPasswordRequest'])->name('customer--forgot-password-request');
Route::post('/customer/forgot-password/submit', [CustomerController::class, 'forgotPasswordSubmit'])->name('customer--forgot-password-submit');
Route::post('/customer/phone-verification/resend', [CustomerController::class, 'phoneVerificationResend'])->name('customer--phone-verification-resend');
Route::post('/customer/phone-verification/verify', [CustomerController::class, 'phoneVerificationVerify'])->name('customer--phone-verification-verify');
Route::post('/customer/check-account', [CustomerController::class, 'checkAccount'])->name('customer--check-account');

Route::post('/agent-home/summary', [AgentController::class, 'homeSummary'])->name('agent-home--summary');
Route::post('/agent-home/sales-overview', [AgentController::class, 'homeSalesOverview'])->name('agent-home--sales-overview');
Route::post('/agent-home/booking-type', [AgentController::class, 'HomeBookingType'])->name('agent-home--booking-type');
Route::post('/agent-home/booking-list', [AgentController::class, 'HomeBookingList'])->name('agent-home--booking-list');
Route::post('/agent-report/data', [AgentController::class, 'ReportData'])->name('agent-home--report-data');
Route::post('/agent-report/detail', [AgentController::class, 'ReportBookingDetail'])->name('agent-home--report-booking-detail');
Route::post('/agent/store', [AgentController::class, 'store'])->name('agent--store');
Route::post('/agent/login', [AgentController::class, 'login'])->name('agent--login');
Route::post('/agent/social-login', [AgentController::class, 'socialLogin'])->name('agent--social-login');
Route::post('/agent/phone-login-request', [AgentController::class, 'phoneLoginRequest'])->name('agent--phone-login-request');
Route::post('/agent/phone-login-verify', [AgentController::class, 'phoneLoginVerify'])->name('agent--phone-login-verify');
Route::post('/agent/email-verification/resend', [AgentController::class, 'emailVerificationResend'])->name('agent--email-verification-resend');
Route::post('/agent/email-verification/verify', [AgentController::class, 'emailVerificationVerify'])->name('agent--email-verification-verify');
Route::post('/agent/forgot-password/request', [AgentController::class, 'forgotPasswordRequest'])->name('agent--forgot-password-request');
Route::post('/agent/forgot-password/submit', [AgentController::class, 'forgotPasswordSubmit'])->name('agent--forgot-password-submit');
Route::post('/agent/phone-verification/resend', [AgentController::class, 'phoneVerificationResend'])->name('agent--phone-verification-resend');
Route::post('/agent/phone-verification/verify', [AgentController::class, 'phoneVerificationVerify'])->name('agent--phone-verification-verify');
Route::post('/agent/check-account', [AgentController::class, 'checkAccount'])->name('agent--check-account');

Route::post('/blog-category/show', [BlogCategoryController::class, 'show'])->name('blog-category--show');

Route::post('/blog/show', [BlogController::class, 'show'])->name('blog--show');
Route::get('/blog/schedule', [BlogController::class, 'schedule'])->name('blog--schedule');

Route::post('/email-subscriptions/store', [EmailSubscriptionsController::class, 'store'])->name('email-subscriptions--store');

Route::get('/cronjob/newsletter', [CronjobController::class, 'newsletter'])->name('cronjob--newsletter');

Route::get('/homepage/airline-partners', [HomepageController::class, 'airlinePartners'])->name('homepage--airline-partners');
Route::get('/homepage/car-brands', [HomepageController::class, 'carBrands'])->name('homepage--car-brands');
Route::get('/homepage/blogs', [HomepageController::class, 'blogs'])->name('homepage--blogs');
Route::get('/homepage/perfect-trip', [HomepageController::class, 'perfectTrip'])->name('homepage--perfect-trip');
Route::get('/homepage/featured-hotels', [HomepageController::class, 'featuredHotels'])->name('homepage--featured-hotels');

Route::post('/cities/autocomplete', [CitiesController::class, 'autocomplete'])->name('cities--autocomplete');

Route::post('/tour-package/show-all', [tourPackageController::class, 'showAll'])->name('tour-package--show-all');
Route::post('/tour-package/tour-details', [tourPackageController::class, 'tourDetails'])->name('tour-package--tour-details');
Route::post('/tour-package/show-review', [tourPackageController::class, 'showReview'])->name('tour-package--show-review');

Route::get('/mailchimp/ping', [mailchimpController::class, 'ping'])->name('mailchimp--ping');
Route::post('/mailchimp/create-contact', [mailchimpController::class, 'createContact'])->name('mailchimp--create-contact');

Route::post('/car-business-booking/car-details', [CarBusinessBookingController::class, 'carDetails'])->name('car-business-booking--car-details');
Route::post('/car-business-booking/passengers-reviews', [CarBusinessBookingController::class, 'passengersReviews'])->name('car-business-booking--passengers-reviews');

// currency api
Route::get('/multicurrency-ping', [CurrencyController::class, 'ping'])->name('multicurrency-ping');
Route::get('/multicurrency-check-currencies', [CurrencyController::class, 'checkCurrencies'])->name('multicurrency-check-currencies');
Route::get('/multicurrency-show-all', [CurrencyController::class, 'showAll'])->name('multicurrency-show-all');
Route::post('/multicurrency-show', [CurrencyController::class, 'show'])->name('multicurrency-show');
Route::post('/multicurrency-convert', [CurrencyController::class, 'convert'])->name('multicurrency-convert');
///////////////////////////////////////////////////////////////////////////////////////////
// GROUP OF JWT TOKEN
///////////////////////////////////////////////////////////////////////////////////////////
Route::group(['middleware' => 'jwt.authentication'], function () {
    Route::post('/admin/linked-devices/show', [AdminLinkedDevicesController::class, 'show'])->name('admin-linked-devices--show');
    Route::post('/admin/linked-devices/logout', [AdminLinkedDevicesController::class, 'logout'])->name('admin-linked-devices--logout');
    Route::post('/admin/linked-devices/status-online', [AdminLinkedDevicesController::class, 'statusOnline'])->name('admin-linked-devices--status-online');
    Route::post('/admin/linked-devices/status-offline', [AdminLinkedDevicesController::class, 'statusOffline'])->name('admin-linked-devices--status-offline');

    Route::post('/customer/personal/show', [CustomerController::class, 'personalShow'])->name('customer--personal-show');
    Route::post('/customer/personal/update', [CustomerController::class, 'personalUpdate'])->name('customer--personal-update');
    Route::post('/customer/payment/show', [CustomerController::class, 'paymentShow'])->name('customer--payment-show');
    Route::post('/customer/payment/update', [CustomerController::class, 'paymentUpdate'])->name('customer--payment-update');
    Route::post('/customer/notification/show', [CustomerController::class, 'notificationShow'])->name('customer--notification-show');
    Route::post('/customer/notification/update', [CustomerController::class, 'notificationUpdate'])->name('customer--notification-update');
    Route::post('/customer/remove-active-session', [CustomerController::class, 'removeActiveSession'])->name('customer--remove-active-session');
    Route::post('/customer/permanent-delete', [CustomerController::class, 'permanentDelete'])->name('customer--permanent-delete');

    Route::post('/customer/linked-devices/show', [CustomerLinkedDevicesController::class, 'show'])->name('customer-linked-devices--show');
    Route::post('/customer/linked-devices/logout', [CustomerLinkedDevicesController::class, 'logout'])->name('customer-linked-devices--logout');
    Route::post('/customer/linked-devices/status-online', [CustomerLinkedDevicesController::class, 'statusOnline'])->name('customer-linked-devices--status-online');
    Route::post('/customer/linked-devices/status-offline', [CustomerLinkedDevicesController::class, 'statusOffline'])->name('customer-linked-devices--status-offline');

    Route::post('/agent/linked-devices/show', [AgentLinkedDevicesController::class, 'show'])->name('agent-linked-devices--show');
    Route::post('/agent/linked-devices/logout', [AgentLinkedDevicesController::class, 'logout'])->name('agent-linked-devices--logout');
    Route::post('/agent/linked-devices/status-online', [AgentLinkedDevicesController::class, 'statusOnline'])->name('agent-linked-devices--status-online');
    Route::post('/agent/linked-devices/status-offline', [AgentLinkedDevicesController::class, 'statusOffline'])->name('agent-linked-devices--status-offline');

    
    Route::post('/car/show', [App\Http\Controllers\CarController::class, 'show']);
    Route::post('/car/detail', [App\Http\Controllers\CarController::class, 'detail']);
    Route::post('/car/filters/city', [App\Http\Controllers\CarController::class, 'filtersCity']);
    Route::post('/car/filters/region', [App\Http\Controllers\CarController::class, 'filtersRegion']);
    Route::post('/car/filters/brand', [App\Http\Controllers\CarController::class, 'filtersBrand']);

    Route::post('/car-business/details/store', [CarBusinessController::class, 'detailsStore'])->name('car-business--details-store');
    Route::post('/car-business/details/show', [CarBusinessController::class, 'detailsShow'])->name('car-business--details-show');
    Route::post('/car-business/location/store', [CarBusinessController::class, 'locationStore'])->name('car-business--location-store');
    Route::post('/car-business/location/show', [CarBusinessController::class, 'locationShow'])->name('car-business--location-show');
    Route::post('/car-business/working-time/store', [CarBusinessController::class, 'workingTimeStore'])->name('car-business--working-time-store');
    Route::post('/car-business/working-time/store-array', [CarBusinessController::class, 'workingTimeStoreArray'])->name('car-business--working-time-store-array');
    Route::post('/car-business/working-time/show', [CarBusinessController::class, 'workingTimeShow'])->name('car-business--working-time-show');
    Route::post('/car-business/fleet/store', [CarBusinessController::class, 'fleetStore'])->name('car-business--fleet-store');
    Route::post('/car-business/fleet/show', [CarBusinessController::class, 'fleetShow'])->name('car-business--fleet-show');
    Route::post('/car-business/fleet/show-v2', [CarBusinessController::class, 'fleetShowV2'])->name('car-business--fleet-show-v2');
    Route::post('/car-business/allocate-fleet', [CarBusinessController::class, 'allocateFleet'])->name('car-business--allocate-fleet');
    Route::post('/car-business/set-pricing', [CarBusinessController::class, 'setPricing'])->name('car-business--set-pricing');
    Route::post('/car-business/car-photo/store', [CarBusinessFleetPhotoController::class, 'store'])->name('car-business--car-photo--store');
    Route::post('/car-business/car-photo/show', [CarBusinessFleetPhotoController::class, 'show'])->name('car-business--car-photo--show');

    Route::post('/car-business/linked-devices/show', [CarBusinessLinkedDevicesController::class, 'show'])->name('car-business-linked-devices--show');
    Route::post('/car-business/linked-devices/logout', [CarBusinessLinkedDevicesController::class, 'logout'])->name('car-business-linked-devices--logout');
    Route::post('/car-business/linked-devices/status-online', [CarBusinessLinkedDevicesController::class, 'statusOnline'])->name('car-business-linked-devices--status-online');
    Route::post('/car-business/linked-devices/status-offline', [CarBusinessLinkedDevicesController::class, 'statusOffline'])->name('car-business-linked-devices--status-offline');

    Route::post('/car-business-booking/show-booking', [CarBusinessBookingController::class, 'showBooking'])->name('car-business-booking--show-booking');
    Route::post('/car-business-booking/add-booking', [CarBusinessBookingController::class, 'addBooking'])->name('car-business-booking--add-booking');
    Route::post('/car-business-booking/update-booking-details', [CarBusinessBookingController::class, 'updateBookingDetails'])->name('car-business-booking--update-booking-details');
    Route::post('/car-business-booking/add-payment', [CarBusinessBookingController::class, 'addPayment'])->name('car-business-booking--add-payment');
    Route::post('/car-business-booking/confirm', [CarBusinessBookingController::class, 'confirm'])->name('car-business-booking--confirm');
    Route::post('/car-business-booking/cancel', [CarBusinessBookingController::class, 'cancel'])->name('car-business-booking--cancel');
    Route::post('/car-business-booking/reschedule', [CarBusinessBookingController::class, 'reschedule'])->name('car-business-booking--reschedule');
    Route::post('/car-business-booking/mark-as', [CarBusinessBookingController::class, 'markAs'])->name('car-business-booking--mark-as');

    Route::post('/car-business-dashboard/overview', [CarBusinessDashboardController::class, 'overview'])->name('car-business-dashboard--overview');
    Route::post('/car-business-dashboard/recent-order', [CarBusinessDashboardController::class, 'recentOrder'])->name('car-business-dashboard--recent-order');
    Route::post('/car-business-dashboard/calendar', [CarBusinessDashboardController::class, 'calendar'])->name('car-business-dashboard--calendar');
    Route::post('/car-business-dashboard/list-booking-calendar', [CarBusinessDashboardController::class, 'listBookingCalendar'])->name('car-business-dashboard--list-booking-calendar');
    Route::post('/car-business-dashboard/not-pickup', [CarBusinessDashboardController::class, 'notPickup'])->name('car-business-dashboard--not-pickup');
    Route::post('/car-business-dashboard/customer-feedback', [CarBusinessDashboardController::class, 'customerFeedback'])->name('car-business-dashboard--customer-feedback');
    Route::post('/car-business-dashboard/customer-feedback-data', [CarBusinessDashboardController::class, 'customerFeedbackData'])->name('car-business-dashboard--customer-feedback-data');

    Route::post('/car-business-allocation/store', [CarBusinessAllocationController::class, 'store'])->name('car-business-allocation--store');
    Route::post('/car-business-allocation/show', [CarBusinessAllocationController::class, 'show'])->name('car-business-allocation--show');
    Route::post('/car-business-allocation/show-for-edit', [CarBusinessAllocationController::class, 'showForEdit'])->name('car-business-allocation--show-for-edit');

    Route::post('/car-business/policies/store-details', [CarBusinessPoliciesController::class, 'detailsStore'])->name('car-business-policies--details-store');
    Route::post('/car-business/policies/show-details', [CarBusinessPoliciesController::class, 'detailsShow'])->name('car-business-policies--details-show');
    Route::post('/car-business/policies/store-insurance', [CarBusinessPoliciesController::class, 'insuranceStore'])->name('car-business-policies--insurance-store');
    Route::post('/car-business/policies/show-insurance', [CarBusinessPoliciesController::class, 'insuranceShow'])->name('car-business-policies--insurance-show');
    Route::post('/car-business/policies/store-individual', [CarBusinessPoliciesController::class, 'individualStore'])->name('car-business-policies--individual-store');
    Route::post('/car-business/policies/show-individual', [CarBusinessPoliciesController::class, 'individualShow'])->name('car-business-policies--individual-show');
    Route::post('/car-business/policies/store-company', [CarBusinessPoliciesController::class, 'companyStore'])->name('car-business-policies--company-store');
    Route::post('/car-business/policies/show-company', [CarBusinessPoliciesController::class, 'companyShow'])->name('car-business-policies--company-show');

    Route::post('/admin/store', [AdminController::class, 'store'])->name('admin--store');
    Route::post('/admin/send-email', [AdminController::class, 'sendEmail'])->name('admin--send-email');

    Route::post('/hotel-category/store', [HotelCategoryController::class, 'store'])->name('hotel-category--store');
    Route::post('/hotel-category/show', [HotelCategoryController::class, 'show'])->name('hotel-category--show');

    Route::post('/hotel/store', [HotelController::class, 'store'])->name('hotel--store');
    Route::post('/hotel/status', [HotelController::class, 'status'])->name('hotel--status');
    Route::post('/hotel/showByStatus', [HotelController::class, 'showByStatus'])->name('hotel--show-by-status');
    Route::post('/hotel/detailForAdmin', [HotelController::class, 'detailForAdmin'])->name('hotel--detail-for-admin');
    Route::post('/hotel/import', [HotelController::class, 'import'])->name('hotel--import');
    Route::post('/hotel/search-by-name', [HotelController::class, 'searchByName'])->name('hotel--search-by-name');
    Route::post('/hotel/update-profile-icon/{id}', [HotelController::class, 'updateProfileIcon'])->name('hotel--update-profile-icon');
    Route::post('/hotel/price-calculation', [HotelController::class, 'priceCalculation'])->name('hotel--price-calculation');

    Route::post('/hotel-layout/store', [HotelLayoutController::class, 'store'])->name('hotel-layout--store');
    Route::post('/hotel-layout/store-v2', [HotelLayoutController::class, 'storeV2'])->name('hotel-layout--store-v2');
    Route::post('/hotel-layout/store-v3', [HotelLayoutController::class, 'storeV3'])->name('hotel-layout--store-v3');
    Route::post('/hotel-layout/show', [HotelLayoutController::class, 'show'])->name('hotel-layout--show');
    Route::post('/hotel-layout/show-v2', [HotelLayoutController::class, 'showV2'])->name('hotel-layout--show-v2');
    Route::post('/hotel-layout/show-v3', [HotelLayoutController::class, 'showV3'])->name('hotel-layout--show-v3');
    Route::post('/hotel-layout/bed/store', [HotelLayoutController::class, 'storeBed'])->name('hotel-bed-layout--store');
    Route::post('/hotel-layout/bed/store-v2', [HotelLayoutController::class, 'storeBedV2'])->name('hotel-bed-layout--store-v2');

    Route::post('/hotel-layout-photo/store', [HotelLayoutPhotoController::class, 'store'])->name('hotel-layout-photo--store');
    Route::post('/hotel-layout-photo/show', [HotelLayoutPhotoController::class, 'show'])->name('hotel-layout-photo--show');
    Route::post('/hotel-layout-photo/show-v2', [HotelLayoutPhotoController::class, 'showV2'])->name('hotel-layout-photo--show-v2');
    Route::post('/hotel-layout-photo/delete', [HotelLayoutPhotoController::class, 'delete'])->name('hotel-layout-photo--delete');
    Route::post('/hotel-layout-photo/delete-v2', [HotelLayoutPhotoController::class, 'deleteV2'])->name('hotel-layout-photo--delete-v2');

    Route::post('/hotel-availability/show', [HotelAvailabilityController::class, 'show'])->name('hotel-availability--show');
    Route::post('/hotel-availability/store', [HotelAvailabilityController::class, 'store'])->name('hotel-availability--store');

    Route::post('/hotel-facilities/store', [HotelFacilitiesController::class, 'store'])->name('hotel-facilities--store');
    Route::post('/hotel-facilities/show', [HotelFacilitiesController::class, 'show'])->name('hotel-facilities--show');

    Route::post('/hotel-amenities/store', [HotelAmenitiesController::class, 'store'])->name('hotel-amenities--store');
    Route::post('/hotel-amenities/update', [HotelAmenitiesController::class, 'update'])->name('hotel-amenities--update');
    Route::post('/hotel-amenities/show', [HotelAmenitiesController::class, 'show'])->name('hotel-amenities--show');
    Route::post('/hotel-amenities/show-v2', [HotelAmenitiesController::class, 'showV2'])->name('hotel-amenities--show-v2');

    Route::post('/hotel-photo/store', [HotelPhotoController::class, 'store'])->name('hotel-photo--store');
    Route::post('/hotel-photo/show', [HotelPhotoController::class, 'show'])->name('hotel-photo--show');
    Route::post('/hotel-photo/delete', [HotelPhotoController::class, 'delete'])->name('hotel-photo--delete');

    Route::post('/hotel-policies/store', [HotelPoliciesController::class, 'store'])->name('hotel-policies--store');
    Route::post('/hotel-policies/show', [HotelPoliciesController::class, 'show'])->name('hotel-policies--show');

    Route::post('/hotel-payments/store', [HotelPaymentsController::class, 'store'])->name('hotel-payments--store');
    Route::post('/hotel-payments/show', [HotelPaymentsController::class, 'show'])->name('hotel-payments--show');

    Route::post('/hotel-booking/store', [HotelBookingController::class, 'store'])->name('hotel-booking--store');
    Route::post('/hotel-booking/payment', [HotelBookingController::class, 'payment'])->name('hotel-booking--payment');
    Route::post('/hotel-booking/show', [HotelBookingController::class, 'show'])->name('hotel-booking--show');
    Route::post('/hotel-booking/detail', [HotelBookingController::class, 'detail'])->name('hotel-booking--detail');
    Route::post('/hotel-booking/confirm', [HotelBookingController::class, 'confirm'])->name('hotel-booking--confirm');
    Route::post('/hotel-booking/reject', [HotelBookingController::class, 'reject'])->name('hotel-booking--reject');
    Route::post('/hotel-booking/cancel', [HotelBookingController::class, 'cancel'])->name('hotel-booking--cancel');

    Route::post('/hotel-review/overall', [HotelReviewController::class, 'overall'])->name('hotel-review--overall');
    Route::post('/hotel-review/show', [HotelReviewController::class, 'show'])->name('hotel-review--show');

    Route::post('/my-review/show', [CustomerReviewController::class, 'show'])->name('my-review--show');
    Route::post('/hotel-review/store', [CustomerReviewController::class, 'storeHotel'])->name('hotel-review--store');
    Route::post('/car-review/store', [CustomerReviewController::class, 'storeCar'])->name('car-review--store');

    Route::post('/hotel-account-menu/account-setting/show', [HotelAccountMenuController::class, 'showAccountSetting'])->name('hotel-account-menu--account-setting-show');
    Route::post('/hotel-account-menu/account-setting/update', [HotelAccountMenuController::class, 'updateAccountSetting'])->name('hotel-account-menu--account-setting-update');
    Route::post('/hotel-account-menu/business-setting-property/show', [HotelAccountMenuController::class, 'showBusinessSettingProperty'])->name('hotel-account-menu--business-setting-property-show');
    Route::post('/hotel-account-menu/business-setting-property/update', [HotelAccountMenuController::class, 'updateBusinessSettingProperty'])->name('hotel-account-menu--business-setting-property-update');
    Route::post('/hotel-account-menu/business-setting-contact/show', [HotelAccountMenuController::class, 'showBusinessSettingContact'])->name('hotel-account-menu--business-setting-contact-show');
    Route::post('/hotel-account-menu/business-setting-contact/update', [HotelAccountMenuController::class, 'updateBusinessSettingContact'])->name('hotel-account-menu--business-setting-contact-update');
    Route::post('/hotel-account-menu/business-setting-location/show', [HotelAccountMenuController::class, 'showBusinessSettingLocation'])->name('hotel-account-menu--business-setting-location-show');
    Route::post('/hotel-account-menu/business-setting-location/update', [HotelAccountMenuController::class, 'updateBusinessSettingLocation'])->name('hotel-account-menu--business-setting-location-update');

    Route::post('/hotel-business/show', [HotelBusinessController::class, 'show'])->name('hotel-business--show');

    Route::post('/hotel-business-dashboard/overview', [HotelBusinessDashboardController::class, 'overview'])->name('hotel-business-dashboard--overview');
    Route::post('/hotel-business-dashboard/latest-booking', [HotelBusinessDashboardController::class, 'latestBooking'])->name('hotel-business-dashboard--latest-booking');

    Route::post('/hotel-business/linked-devices/show', [HotelBusinessLinkedDevicesController::class, 'show'])->name('hotel-business-linked-devices--show');
    Route::post('/hotel-business/linked-devices/logout', [HotelBusinessLinkedDevicesController::class, 'logout'])->name('hotel-business-linked-devices--logout');
    Route::post('/hotel-business/linked-devices/status-online', [HotelBusinessLinkedDevicesController::class, 'statusOnline'])->name('hotel-business-linked-devices--status-online');
    Route::post('/hotel-business/linked-devices/status-offline', [HotelBusinessLinkedDevicesController::class, 'statusOffline'])->name('hotel-business-linked-devices--status-offline');

    Route::post('/hotel-business-reservation/show', [HotelBusinessReservationController::class, 'show'])->name('hotel-business-reservation--show');
    Route::post('/hotel-business-reservation/detail', [HotelBusinessReservationController::class, 'detail'])->name('hotel-business-reservation--detail');
    Route::post('/hotel-business-reservation/update-note', [HotelBusinessReservationController::class, 'updateNote'])->name('hotel-business-reservation--update-note');
    Route::post('/hotel-business-reservation/mark-as-checkin', [HotelBusinessReservationController::class, 'markAsCheckin'])->name('hotel-business-reservation--mark-as-checkin');
    Route::post('/hotel-business-reservation/mark-as-checkout', [HotelBusinessReservationController::class, 'markAsCheckout'])->name('hotel-business-reservation--mark-as-checkout');
    Route::post('/hotel-business-reservation/mark-as-checkout-v2', [HotelBusinessReservationController::class, 'markAsCheckoutV2'])->name('hotel-business-reservation--mark-as-checkout-v2');
    Route::post('/hotel-business-reservation/mark-as-noshow', [HotelBusinessReservationController::class, 'markAsNoshow'])->name('hotel-business-reservation--mark-as-noshow');
    Route::post('/hotel-business-reservation/mark-invalid-creditcard', [HotelBusinessReservationController::class, 'markInvalidCreditcard'])->name('hotel-business-reservation--mark-invalid-creditcard');
    Route::post('/hotel-business-reservation/report-guest-misconduct', [HotelBusinessReservationController::class, 'reportGuestMisconduct'])->name('hotel-business-reservation--report-guest-misconduct');

    Route::get('/admin-agent/statistic', [AdminAgentController::class, 'statistic'])->name('admin-agent--statistic');
    Route::post('/admin-agent/data', [AdminAgentController::class, 'data'])->name('admin-agent--data');
    Route::post('/admin-agent/agent-details', [AdminAgentController::class, 'agentDetails'])->name('admin-agent--agent-details');
    Route::post('/admin-agent/update-status', [AdminAgentController::class, 'updateStatus'])->name('admin-agent--update-status');

    Route::get('/admin-hotel-business/hotel-partner-statistic', [AdminHotelBusinessController::class, 'hotelPartnerStatistic'])->name('admin-hotel-business--hotel-partner-statistic');
    Route::post('/admin-hotel-business/hotel-partner', [AdminHotelBusinessController::class, 'hotelPartner'])->name('admin-hotel-business--hotel-partner');
    Route::post('/admin-hotel-business/hotel-basic-info', [AdminHotelBusinessController::class, 'hotelBasicInfo'])->name('admin-hotel-business--hotel-basic-info');
    Route::post('/admin-hotel-business/hotel-details', [AdminHotelBusinessController::class, 'hotelDetails'])->name('admin-hotel-business--hotel-details');
    Route::post('/admin-hotel-business/overview-revenue', [AdminHotelBusinessController::class, 'overviewRevenue'])->name('admin-hotel-business--overview-revenue');
    Route::post('/admin-hotel-business/delete', [AdminHotelBusinessController::class, 'delete'])->name('admin-hotel-business--delete');

    Route::get('/admin-car-business/car-partner-statistic', [AdminCarBusinessController::class, 'carPartnerStatistic'])->name('admin-car-business--car-partner-statistic');
    Route::post('/admin-car-business/car-partner', [AdminCarBusinessController::class, 'carPartner'])->name('admin-car-business--car-partner');
    Route::post('/admin-car-business/car-details', [AdminCarBusinessController::class, 'carDetails'])->name('admin-car-business--car-details');
    Route::post('/admin-car-business/overview-revenue', [AdminCarBusinessController::class, 'overviewRevenue'])->name('admin-car-business--overview-revenue');
    Route::post('/admin-car-business/overview-booking', [AdminCarBusinessController::class, 'overviewBooking'])->name('admin-car-business--overview-booking');
    Route::post('/admin-car-business/fleet-facilities/show', [AdminCarBusinessController::class, 'showFleetFacilities'])->name('admin-car-business--fleet-facilities-show');
    Route::post('/admin-car-business/fleet-facilities/store', [AdminCarBusinessController::class, 'storeFleetFacilities'])->name('admin-car-business--fleet-facilities-store');
    Route::post('/admin-car-business/fleet-photo/show', [AdminCarBusinessController::class, 'showFleetPhoto'])->name('admin-car-business--fleet-photo-show');
    Route::post('/admin-car-business/fleet-photo/store', [AdminCarBusinessController::class, 'storeFleetPhoto'])->name('admin-car-business--fleet-photo-store');
    Route::post('/admin-car-business/fleet-photo/delete', [AdminCarBusinessController::class, 'deleteFleetPhoto'])->name('admin-car-business--fleet-photo-delete');
    Route::post('/admin-car-business/import', [AdminCarBusinessController::class, 'import'])->name('admin-car-business--import');

    Route::get('/admin-dashboard/summary', [AdminDashboardController::class, 'summary'])->name('admin-dashboard--summary');
    Route::post('/admin-dashboard/booking-overview', [AdminDashboardController::class, 'bookingOverview'])->name('admin-dashboard--booking-overview');
    Route::post('/admin-dashboard/monthly-report', [AdminDashboardController::class, 'monthlyReport'])->name('admin-dashboard--monthly-report');
    Route::get('/admin-dashboard/customer-satisfaction', [AdminDashboardController::class, 'customerSatisfaction'])->name('admin-dashboard--customer-satisfaction');
    Route::get('/admin-dashboard/latest-booking', [AdminDashboardController::class, 'latestBooking'])->name('admin-dashboard--latest-booking');

    Route::get('/admin-car-booking/summary', [AdminCarBookingController::class, 'summary'])->name('admin-car-booking--summary');
    Route::post('/admin-car-booking/data', [AdminCarBookingController::class, 'data'])->name('admin-car-booking--data');
    Route::post('/admin-car-booking/booking-details', [AdminCarBookingController::class, 'bookingDetails'])->name('admin-car-booking--booking-details');
    Route::post('/admin-car-booking/update-status', [AdminCarBookingController::class, 'updateStatus'])->name('admin-car-booking--update-status');


    Route::post('admin-email/create-email', [AdminEmailController::class, 'createEmail'])->name('admin-email--create-email');
    Route::post('admin-email/show-all', [AdminEmailController::class, 'showAll'])->name('admin-email--show-all');
    Route::post('admin-email/show', [AdminEmailController::class, 'show'])->name('admin-email--show');
    Route::post('admin-email/update-status', [AdminEmailController::class, 'updateStatus'])->name('admin-email--update-status');
    Route::post('admin-email/reply-email', [AdminEmailController::class, 'replyEmail'])->name('admin-email--reply-email');
    Route::post('admin-email/delete-email', [AdminEmailController::class, 'deleteEmail'])->name('admin-email--delete-email');

    Route::get('admin-notifications/show-all', [adminNotificationsController::class, 'showAll'])->name('admin-notifications--show-all');
    Route::post('admin-notifications/mark-as-read', [adminNotificationsController::class, 'markAsRead'])->name('admin-notifications--mark-as-read');

    Route::get('/admin-customer/statistic', [AdminCustomerController::class, 'statistic'])->name('admin-customer--statistic');
    Route::post('/admin-customer/list', [AdminCustomerController::class, 'list'])->name('admin-customer--list');
    Route::post('/admin-customer/details', [AdminCustomerController::class, 'details'])->name('admin-customer--details');
    Route::post('/admin-customer/block', [AdminCustomerController::class, 'block'])->name('admin-customer--block');
    Route::post('/admin-customer/unblock', [AdminCustomerController::class, 'unblock'])->name('admin-customer--unblock');
    Route::post('/admin-customer/suspend', [AdminCustomerController::class, 'suspend'])->name('admin-customer--suspend');
    Route::post('/admin-customer/unsuspend', [AdminCustomerController::class, 'unsuspend'])->name('admin-customer--unsuspend');

    Route::get('/admin-hotel-booking/show-all', [AdminHotelBookingController::class, 'showAll'])->name('admin-hotel-booking--show-all');
    Route::get('/admin-hotel-booking/summary', [AdminHotelBookingController::class, 'summary'])->name('admin-hotel-booking--summary');
    Route::post('/admin-hotel-booking/data', [AdminHotelBookingController::class, 'data'])->name('admin-hotel-booking--data');
    Route::post('/admin-hotel-booking/show', [AdminHotelBookingController::class, 'show'])->name('admin-hotel-booking--show');
    Route::post('/admin-hotel-booking/update-status', [AdminHotelBookingController::class, 'updateStatus'])->name('admin-hotel-booking--update-status');
    Route::post('/admin-hotel-booking/delete', [AdminHotelBookingController::class, 'delete'])->name('admin-hotel-booking--delete');

    Route::post('/blog-category/store', [BlogCategoryController::class, 'store'])->name('blog-category--store');

    Route::post('/blog/show-all', [BlogController::class, 'showAll'])->name('blog--show-all');
    Route::post('/blog/store', [BlogController::class, 'store'])->name('blog--store');
    Route::post('/blog/update-status', [BlogController::class, 'updateStatus'])->name('blog--update-status');

    Route::post('/airline-partners/store', [AirlinePartnersController::class, 'store'])->name('airline-partners--store');

    // ============================================================
    // FLIGHT BOOKING GROUP
    // ============================================================
    Route::prefix('flight-booking')->group(function () {
    
    Route::post('/store', [FlightBookingController::class, 'store'])
        ->name('flight-booking.store');
    
    Route::match(['GET', 'POST'], '/show', [FlightBookingController::class, 'show'])
        ->name('flight-booking.show');
    
    Route::post('/detail', [FlightBookingController::class, 'detail'])
        ->name('flight-booking.detail');
    
    Route::post('/confirm', [FlightBookingController::class, 'confirm'])
        ->name('flight-booking.confirm');
    
    Route::post('/cancel', [FlightBookingController::class, 'cancel'])
        ->name('flight-booking.cancel');
    
    Route::get('/history/{id_customer}', [FlightBookingController::class, 'history'])
        ->name('flight-booking.history');
    
    Route::get('/check-expired', [FlightBookingController::class, 'checkExpiredBookings'])
        ->name('flight-booking.check-expired');
    
    Route::get('/cron-check', [FlightBookingController::class, 'checkExpiredBookings'])
        ->name('flight-booking.cron');
    });

    // ============================================================
    // FLIGHT PAYMENT GROUP
    // ============================================================
    Route::prefix('flight-payments')->group(function () {
    
    Route::post('/store', [FlightPaymentController::class, 'store'])
        ->name('flight-payments.store');

    Route::post('/show', [FlightPaymentController::class, 'show'])
        ->name('flight-payments.show');
    });     

    Route::post('/car-brands/store', [CarBrandsController::class, 'store'])->name('car-brands--store');

    Route::post('/featured-city/store', [FeaturedCityController::class, 'store'])->name('featured-city--store');
    Route::post('/featured-city/show', [FeaturedCityController::class, 'show'])->name('featured-city--show');
    Route::get('/featured-city/available-city', [FeaturedCityController::class, 'availableCity'])->name('featured-city--available-city');

    Route::get('/job/show-all', [JobController::class, 'showAll'])->name('job--show-all');
    Route::post('/job/show', [JobController::class, 'show'])->name('job--show');
    Route::post('/job/store', [JobController::class, 'store'])->name('job--store');
    Route::post('/job/search', [JobController::class, 'search'])->name('job--search');

    Route::get('/job-categories/show-all', [JobCategoriesController::class, 'showAll'])->name('job-categories--show-all');
    Route::post('/job-categories/store', [JobCategoriesController::class, 'store'])->name('job-categories--store');

    Route::post('/admin-tour-package/show-all', [AdminTourPackageController::class, 'showAll'])->name('admin-tour-package--show-all');

    Route::post('/tour-package/information-store', [tourPackageController::class, 'informationStore'])->name('tour-package-information-store');
    Route::post('/tour-package/more-information-show-all', [tourPackageController::class, 'moreInformationShowAll'])->name('tour-package-more-information-show-all');
    Route::get('/tour-package/perfect-trip', [tourPackageController::class, 'perfectTrip'])->name('tour-package--perfect-trip');
    Route::post('/tour-package/store', [tourPackageController::class, 'store'])->name('tour-package--store');
    Route::post('/tour-package/plan-store', [tourPackageController::class, 'planStore'])->name('tour-package--plan-store');
    Route::post('/tour-package/photos-store', [tourPackageController::class, 'photosStore'])->name('tour-package--photos-store');
    Route::post('/tour-package/show-photo', [tourPackageController::class, 'showPhoto'])->name('tour-package--show-photo');
    Route::post('/tour-package/facilities-store', [tourPackageController::class, 'facilitiesStore'])->name('tour-package--facilities-store');
    Route::post('/tour-package/booking', [tourPackageController::class, 'booking'])->name('tour-package--booking');
    Route::post('/tour-package/show-booking', [tourPackageController::class, 'showBooking'])->name('tour-package--show-booking');
    Route::post('/tour-package/update-status-booking', [tourPackageController::class, 'updateStatusBooking'])->name('tour-package--update-status-booking');
    Route::post('/tour-package/mark-as-completed', [tourPackageController::class, 'markAsCompleted'])->name('tour-package--mark-as-completed');
    Route::post('/tour-package/customer-review', [tourPackageController::class, 'customerReview'])->name('tour-package--customer-review');
    Route::post('/tour-package/payment', [tourPackageController::class, 'payment'])->name('tour-package--payment');

    // Booking.com Rapid-API
    Route::post('/booking-dot-com/hotels/synchronize', [BookingDotComController::class, 'hotelsSynchronize'])->name('booking-dot-com--hotels-synchronize');

    Route::post('/withdraw/store', [WithdrawController::class, 'store'])->name('withdraw-store');
    Route::post('/withdraw/show', [WithdrawController::class, 'show'])->name('withdraw-show');
    Route::post('/withdraw/update-status', [WithdrawController::class, 'updateStatus'])->name('withdraw-update-status');
    Route::post('/admin-withdraw/overview', [WithdrawController::class, 'overview'])->name('admin-withdraw/overview');

    Route::post('/hotel-price-calculation/store', [PriceCalculationController::class, 'store'])->name('hotel-price-calculation--store');
    Route::post('/hotel-price-calculation/show', [PriceCalculationController::class, 'show'])->name('hotel-price-calculation--show');
});
///////////////////////////////////////////////////////////////////////////////////////////
// END GROUP OF JTW TOKEN
///////////////////////////////////////////////////////////////////////////////////////////
