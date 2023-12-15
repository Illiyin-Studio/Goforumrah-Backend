<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

use App\Models\Hotel;
use App\Models\HotelBusiness;
use App\Models\HotelCategory;
use App\Models\HotelFacilities;
use App\Models\HotelPhoto;
use App\Models\HotelPolicies;
use App\Models\HotelLayout;
use App\Models\HotelLayoutPhoto;

class HotelsImport implements ToModel, WithHeadingRow
{
    public function model(array $row)
    {
        $hotel_business = HotelBusiness::find($row['id_hotel_business']);
        if (!$hotel_business) {
            $hotel_business = HotelBusiness::where('soft_delete', 0)
                ->first();
        }
        $hotel_category = HotelCategory::where('soft_delete', 0)
            ->first();
        if ($row['name'] != null) {
            $hotel = Hotel::where('property_name', $row['name'])
                ->where('country', $row['country'])
                ->where('city', $row['city'])
                ->where('postcode', $row['postal_code'])
                ->first();

            if (!$hotel) {
                $hotel = new Hotel();
                $hotel->id_hotel_business = $hotel_business->id_hotel_business;
                $hotel->id_hotel_category = $hotel_category->id_hotel_category;
                $hotel->type_hotel = 1;
                $hotel->property_name = $row['name'];
                $hotel->country = $row['country'];
                $hotel->city = $row['city'];
                $hotel->postcode = $row['postal_code'];
            }

            $hotel->id_hotel_business = $hotel_business->id_hotel_business;
            $hotel->description = $row['description'];
            $hotel->star_rating = substr_count($row['rating'], '*');
            $hotel->street_address = $row['address'];
            $hotel->soft_delete = 0;
            $hotel->save();

            // Save Facilities
            try {
                $hotel_facilities = HotelFacilities::where('id_hotel', $hotel->id_hotel)
                    ->first();

                if (!$hotel_facilities) {
                    $hotel_facilities = new HotelFacilities();
                    $hotel_facilities->id_hotel = $hotel->id_hotel;
                }

                $hotel_facilities->parking = $row['parking'];
                $hotel_facilities->breakfast = $row['breakfast'];
                $hotel_facilities->breakfast_price = $row['breakfast_price'];
                $hotel_facilities->languages = $row['languages'];
                $hotel_facilities->facilities = $row['special_facility'];
                $hotel_facilities->soft_delete = 0;
                $hotel_facilities->save();
            } catch (\Throwable $th) {
                //throw $th;
            }

            // Save Hotel Images
            try {
                $hotel_images = explode(';', $row['hotel_images']);
                foreach ($hotel_images as $key => $value) {
                    $value = ltrim(preg_replace('/\s+/', ' ', $value));
                    if ($value != 'None' && $value != 'none' && $value != null) {
                        $hotel_photo = HotelPhoto::where('id_hotel', $hotel->id_hotel)
                            ->where('photo', $value)
                            ->first();

                        if (!$hotel_photo) {
                            $hotel_photo = new HotelPhoto();
                            $hotel_photo->id_hotel = $hotel->id_hotel;
                            $hotel_photo->photo = $value;
                        }

                        $hotel_photo->soft_delete = 0;
                        $hotel_photo->save();
                    }
                }
            } catch (\Throwable $th) {
                //throw $th;
            }

            // Save Hotel Policies
            try {
                $hotel_policies = HotelPolicies::where('id_hotel', $hotel->id_hotel)
                    ->first();

                if (!$hotel_policies) {
                    $get_checkin = explode('-', $row['policy_checkin']);
                    $get_checkout = explode('-', $row['policy_checkout']);

                    $hotel_policies = new HotelPolicies();
                    $hotel_policies->id_hotel = $hotel->id_hotel;
                }

                $hotel_policies->checkin_from = $get_checkin[0] ?? '16:00';
                $hotel_policies->checkin_to = $get_checkin[1] ?? '23:00';
                $hotel_policies->checkout_from = $get_checkout[0] ?? '06:00';
                $hotel_policies->checkout_to = $get_checkout[1] ?? '13:00';
                $hotel_policies->pets = $row['policy_pets'] == "No" ? 0 : 1;
                $hotel_policies->soft_delete = 0;
                $hotel_policies->save();
            } catch (\Throwable $th) {
                //throw $th;
            }

            // Save Hotel Layout
            try {
                $room_name = strtolower(explode(' ', trim($row['room_type']))[0]) == 'Deluxe' ? 'Deluxe Room' : 'Standart Room';
                $hotel_layout = HotelLayout::where('id_hotel', $hotel->id_hotel)
                    ->where('room_name', $room_name)
                    ->where('room_type', $row['room_type'])
                    ->first();

                if (!$hotel_layout) {
                    $hotel_layout = new HotelLayout();
                    $hotel_layout->id_hotel = $hotel->id_hotel;
                    $hotel_layout->room_name = $room_name;
                    $hotel_layout->room_type = $row['room_type'];
                }

                $hotel_layout->number_of_room = $row['total_room'] ?? 1;
                $hotel_layout->guest_count = $row['max_person'] ?? 1;
                $hotel_layout->room_size = $row['room_size'];
                $hotel_layout->price = (float)str_replace('$', '', $row['price']);
                $hotel_layout->soft_delete = 0;
                $hotel_layout->save();

                // Save Hotel Layout Photos
                $room_photos = explode(';', $row['room_images']);
                foreach ($room_photos as $key => $value) {
                    $value = ltrim(preg_replace('/\s+/', ' ', $value));
                    if ($value != 'None' && $value != 'none' && $value != null) {
                        $layout_photo = HotelLayoutPhoto::where('id_hotel_layout', $hotel_layout->id_hotel_layout)
                            ->where('photo', $value)
                            ->first();

                        if (!$layout_photo) {
                            $layout_photo = new HotelLayoutPhoto();
                            $layout_photo->id_hotel_layout = $hotel_layout->id_hotel_layout;
                            $layout_photo->photo = $value;
                        }

                        $layout_photo->soft_delete = 0;
                        $layout_photo->save();
                    }
                }
            } catch (\Throwable $th) {
                throw $th;
            }
        }
    }
}
