<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class HotelSeeder extends Seeder
{
    public function run()
    {
        $now = Carbon::now();

        // =====================================================================
        // 1. HOTEL CATEGORIES
        // =====================================================================
        DB::table('hotel_category')->insert([
            ['name' => 'Budget Hotel',    'detail' => 'Affordable accommodation for budget travelers',                   'icon' => 'https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?w=400', 'icon_name' => 'budget-hotel',    'soft_delete' => 0, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Boutique Hotel',  'detail' => 'Unique and stylish smaller hotels with personalized service',     'icon' => 'https://images.unsplash.com/photo-1551882547-ff40c63fe5fa?w=400', 'icon_name' => 'boutique-hotel',  'soft_delete' => 0, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Luxury Hotel',    'detail' => 'Premium accommodation with top-tier services and facilities',     'icon' => 'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=400', 'icon_name' => 'luxury-hotel',    'soft_delete' => 0, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Resort',          'detail' => 'Full-service resort with extensive amenities and activities',     'icon' => 'https://images.unsplash.com/photo-1582719508461-905c673771fd?w=400', 'icon_name' => 'resort-hotel',    'soft_delete' => 0, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Apartment Hotel', 'detail' => 'Self-contained apartments with hotel services for extended stay', 'icon' => 'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?w=400', 'icon_name' => 'apartment-hotel', 'soft_delete' => 0, 'created_at' => $now, 'updated_at' => $now],
        ]);

        // =====================================================================
        // 2. HOTEL BUSINESS ACCOUNTS (7 akun, 1 per kota)
        // =====================================================================
        DB::table('hotel_business')->insert([
            ['firstname' => 'Ahmad',    'lastname' => 'Fauzi',       'email' => 'ahmad.fauzi@hotelbusiness.com',       'username' => 'ahmadfauzi_hb',       'phone' => '+966501111001', 'password' => Hash::make('Password123!'), 'status' => 1, 'soft_delete' => 0, 'created_at' => $now, 'updated_at' => $now],
            ['firstname' => 'Khalid',   'lastname' => 'Al-Rashidi',  'email' => 'khalid.rashidi@hotelbusiness.com',    'username' => 'khalidrashidi_hb',    'phone' => '+966501111002', 'password' => Hash::make('Password123!'), 'status' => 1, 'soft_delete' => 0, 'created_at' => $now, 'updated_at' => $now],
            ['firstname' => 'Siti',     'lastname' => 'Rahmawati',   'email' => 'siti.rahmawati@hotelbusiness.com',    'username' => 'sitirahmawati_hb',    'phone' => '+966501111003', 'password' => Hash::make('Password123!'), 'status' => 1, 'soft_delete' => 0, 'created_at' => $now, 'updated_at' => $now],
            ['firstname' => 'Omar',     'lastname' => 'Al-Zahrани', 'email' => 'omar.alzahrani@hotelbusiness.com',    'username' => 'alzahrani_hb',        'phone' => '+966501111004', 'password' => Hash::make('Password123!'), 'status' => 1, 'soft_delete' => 0, 'created_at' => $now, 'updated_at' => $now],
            ['firstname' => 'Fatimah',  'lastname' => 'Al-Ghamdi',   'email' => 'fatimah.alghamdi@hotelbusiness.com',  'username' => 'alghamdi_hb',         'phone' => '+966501111005', 'password' => Hash::make('Password123!'), 'status' => 1, 'soft_delete' => 0, 'created_at' => $now, 'updated_at' => $now],
            ['firstname' => 'Hassan',   'lastname' => 'Al-Qahtani',  'email' => 'hassan.alqahtani@hotelbusiness.com',  'username' => 'alqahtani_hb',        'phone' => '+966501111006', 'password' => Hash::make('Password123!'), 'status' => 1, 'soft_delete' => 0, 'created_at' => $now, 'updated_at' => $now],
            ['firstname' => 'Noor',     'lastname' => 'Al-Harbi',    'email' => 'noor.alharbi@hotelbusiness.com',      'username' => 'alharbi_hb',          'phone' => '+966501111007', 'password' => Hash::make('Password123!'), 'status' => 1, 'soft_delete' => 0, 'created_at' => $now, 'updated_at' => $now],
        ]);

        $hb = [];
        $hb[1] = DB::table('hotel_business')->where('username', 'ahmadfauzi_hb')->value('id_hotel_business');
        $hb[2] = DB::table('hotel_business')->where('username', 'khalidrashidi_hb')->value('id_hotel_business');
        $hb[3] = DB::table('hotel_business')->where('username', 'sitirahmawati_hb')->value('id_hotel_business');
        $hb[4] = DB::table('hotel_business')->where('username', 'alzahrani_hb')->value('id_hotel_business');
        $hb[5] = DB::table('hotel_business')->where('username', 'alghamdi_hb')->value('id_hotel_business');
        $hb[6] = DB::table('hotel_business')->where('username', 'alqahtani_hb')->value('id_hotel_business');
        $hb[7] = DB::table('hotel_business')->where('username', 'alharbi_hb')->value('id_hotel_business');

        $cat = [];
        $cat[1] = DB::table('hotel_category')->where('name', 'Budget Hotel')->value('id_hotel_category');
        $cat[2] = DB::table('hotel_category')->where('name', 'Boutique Hotel')->value('id_hotel_category');
        $cat[3] = DB::table('hotel_category')->where('name', 'Luxury Hotel')->value('id_hotel_category');
        $cat[4] = DB::table('hotel_category')->where('name', 'Resort')->value('id_hotel_category');
        $cat[5] = DB::table('hotel_category')->where('name', 'Apartment Hotel')->value('id_hotel_category');

        $imgs = [
            'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=600',
            'https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?w=600',
            'https://images.unsplash.com/photo-1551882547-ff40c63fe5fa?w=600',
            'https://images.unsplash.com/photo-1582719508461-905c673771fd?w=600',
            'https://images.unsplash.com/photo-1445019980597-93fa8acb246c?w=600',
            'https://images.unsplash.com/photo-1542314831-068cd1dbfeeb?w=600',
            'https://images.unsplash.com/photo-1611892440504-42a792e24d32?w=600',
            'https://images.unsplash.com/photo-1578683010236-d716f9a3f461?w=600',
            'https://images.unsplash.com/photo-1564501049412-61c2a3083791?w=600',
            'https://images.unsplash.com/photo-1571003123894-1f0594d2b5d9?w=600',
        ];

        // =====================================================================
        // 3. HOTEL DATA PER KOTA
        // Format: [hb_key, cat_key, name, city, star, street, street2, postcode,
        //          desc, contact, phone, alt_phone, img_index, viewed]
        //
        // Makkah & Madinah: viewed 300-500, star 4-5 (paling populer)
        // Kota lain: viewed 50-200, star 2-4
        // =====================================================================
        $hotelsData = [

            // =================================================================
            // MAKKAH — HB1: Ahmad Fauzi (viewed tinggi, rating tinggi)
            // =================================================================
            [$hb[1],$cat[3],'Al Safwah Royale Orchid Hotel','Makkah',5,'Ibrahim Al Khalil Road, Ajyad','Ibrahim Al Khalil Road, Ajyad, Al Haram District, Makkah 24231','24231','Facing Meccas King Abdulaziz Gate, Al Safwah offers modern accommodation in a high rise at Al Haram Al Makky Yard. Features free Wi-Fi, elegantly furnished rooms with flat-screen satellite TVs, and a restaurant serving traditional Saudi specialities.','Ahmad Safwah','+96625001001','+96625001002',0,487],
            [$hb[1],$cat[3],'Hilton Suites Makkah','Makkah',5,'Ibrahim Al Khalil Street, Abraj Al Bait','Ibrahim Al Khalil Street, Abraj Al Bait Complex, Al Haram District, Makkah 24231','24231','Overlooking the Holy Haram, Hilton Suites Makkah is situated in the heart of Makkah, minutes walk from the Grand Mosque. The hotel provides free Wi-Fi and has 484 well-appointed rooms and luxury suites facing the Holy Haram.','Hilton Manager','+96625002001','+96625002002',1,465],
            [$hb[1],$cat[3],'Swissotel Makkah','Makkah',5,'Abraj Al Bait Towers, Al Haram','King Abdul Aziz Endowment, Abraj Al Bait Complex, Om AlQura Street, Makkah 21955','21955','As part of the prestigious Abraj Al Bait complex, Swissotel Makkah is a contemporary five-star hotel only 100 metres from Masjid Al Haraam, overlooking the Kaaba. All suites feature flat-screen TV, minibar and marble bathrooms.','Swissotel GM','+96625003001','+96625003002',2,478],
            [$hb[1],$cat[4],'Shaza Makkah Resort','Makkah',5,'Jabal Omar, Al Haram District','Jabal Al Kaabah Road, Harrat Al Bab, Makkah 24231','24231','Shaza Makkah at Jabal Kaaba offers 251 guestrooms and suites with free WiFi, flat-screen TV, rain shower and 24-hour room service. Features two signature restaurants and a dedicated kids club.','Shaza GM','+96625004001','+96625004002',3,455],
            [$hb[1],$cat[3],'Conrad Makkah','Makkah',5,'King Abdul Aziz Road, Al Haram','Ibrahim Al Khalil PO Box 19923, King Abdul Aziz Road, Makkah 21955','21955','Set in the heart of Makkah, Conrad is steps from the Kaaba and the Holy Mosque. Spacious modern rooms with complimentary WiFi. Some suites provide Haram or Kaaba views with exclusive butler service.','Conrad GM','+96625005001','+96625005002',4,445],
            [$hb[1],$cat[3],'Makkah Clock Royal Tower Fairmont','Makkah',5,'King Abdul Aziz Endowment, Abraj Al Bait','King Abdul Aziz Endowment, Abraj Al Bait Complex, Makkah 21955','21955','Situated only 100 meters from Masjid al-Haram, this 76-storey luxury hotel is one of the tallest buildings in the world. Features 9 dining venues, a fully equipped fitness centre, hot tub and sauna.','Fairmont GM','+96625006001','+96625006002',5,498],
            [$hb[1],$cat[2],'Al Marwa Rayhaan Hotel','Makkah',4,'Ajyad Street, Al Haram District','Abraj Al Bait, Ajyad Street, Al Haram District, Makkah 21955','24231','Al Marwa Rayhaan is a deluxe boutique hotel in Makkah\'s Clock Towers Complex with Wi-Fi, views of Masjid Al Haram and the Kaaba. Features 3 restaurants serving international and Arabic specialties.','Marwa Reception','+96625007001','+96625007002',6,412],
            [$hb[1],$cat[2],'Al Shohada Hotel Makkah','Makkah',4,'Al Shohada Road, Misfalah','Ajyad St, Al Shohada Road, Misfalah, Makkah 21955','24236','Within walking distance of Al Masjid Al Haram, Al Shohada Hotel offers luxurious rooms with LCD TVs. Features a business centre, foot massage service and a restaurant serving local and international cuisine.','Shohada Mgr','+96625008001','+96625008002',7,387],
            [$hb[1],$cat[1],'Hotel Al Masa Makkah','Makkah',3,'Kudai Road, Al Aziziyah','Kudai Road, Al Aziziyah District, Makkah 24243','24243','Comfortable budget accommodation in Al Aziziyah with easy access to the Grand Mosque via free shuttle. Clean rooms with satellite TV, air conditioning and private bathrooms.','Al Masa Staff','+96625009001','+96625009002',8,321],
            [$hb[1],$cat[1],'Makkah Budget Inn','Makkah',2,'Kudai Street, Al Aziziyah','Kudai Street, Al Aziziyah District, Makkah 24243','24243','No-frills affordable accommodation for budget-conscious pilgrims with clean rooms and friendly staff. Provides essential amenities including air conditioning, free WiFi and 24-hour reception.','Budget Inn Mgr','+96625010001','+96625010002',9,312],

            // =================================================================
            // MADINAH — HB2: Khalid Al-Rashidi (viewed tinggi, rating tinggi)
            // =================================================================
            [$hb[2],$cat[3],'Al Rawda Royal Inn Madinah','Madinah',5,'King Faisal Road, Al Rawda District','King Faisal Road, Al Rawda District, Central Madinah 42311','42311','Royal 5-star property in Al Rawda with direct access to Al-Masjid An-Nabawi and luxury facilities. Features opulent suites, multiple dining venues and a dedicated concierge for pilgrims.','Rawda Royal GM','+96648001001','+96648001002',0,492],
            [$hb[2],$cat[3],'Anwar Al Madinah Movenpick','Madinah',5,'King Faisal Road, Near Haram','Madinah Al Bait Complex, King Faisal Road, Near Al-Masjid An-Nabawi, Madinah 42311','42311','Distinguished Movenpick property in Madinah with Swiss precision hospitality. Located minutes from the Prophet\'s Mosque with elegant rooms, multiple restaurants and a dedicated Hajj and Umrah service desk.','Movenpick GM','+96648002001','+96648002002',1,481],
            [$hb[2],$cat[3],'Crowne Plaza Madinah','Madinah',5,'King Faisal Road, Central Madinah','King Faisal Road, Central Madinah, Near Al-Masjid An-Nabawi 42311','42311','International 5-star hotel in central Madinah with excellent facilities and professional service. Features spacious rooms with Haram views, multiple dining venues, a fitness center and business facilities.','Crowne Plaza GM','+96648003001','+96648003002',2,476],
            [$hb[2],$cat[3],'Grand Al Eiman Madinah','Madinah',5,'Prince Abdul Majeed Road','Prince Abdul Majeed Road, Near Al-Masjid An-Nabawi, Madinah 42311','42311','Grand luxury hotel near the Prophet\'s Mosque with opulent interiors, premium dining and spa facilities. Offers panoramic views of the holy city and butler service.','Grand Eiman GM','+96648004001','+96648004002',3,468],
            [$hb[2],$cat[2],'Dar Al Taqwa Hotel','Madinah',4,'King Abdul Aziz Road, Central Area','King Abdul Aziz Road, Central Area, Near Al-Masjid An-Nabawi, Madinah 42311','42311','Prestigious boutique hotel in the heart of Madinah, offering serene environment close to the Prophet\'s Mosque. Features elegantly decorated rooms, a restaurant and 24-hour front desk.','Dar Manager','+96648005001','+96648005002',4,435],
            [$hb[2],$cat[2],'Madinah Hilton Hotel','Madinah',4,'Sultana Road, Al Anbariyah','Sultana Road, Al Anbariyah District, Madinah 42311','42311','Sophisticated boutique hotel in Al Anbariyah with elegant decor and multiple dining options. Walking distance to the Prophet\'s Mosque with free shuttle service and business facilities.','Hilton Madinah','+96648006001','+96648006002',5,421],
            [$hb[2],$cat[2],'Al Noor Hotel Madinah','Madinah',4,'Quba Road, Al Anbariyah','Quba Road, Al Anbariyah District, Madinah 42311','42311','Welcoming boutique hotel near Quba Mosque with tasteful Islamic architecture and personalized guest services. Features beautiful rooms, a rooftop restaurant with Haram views and free shuttle.','Noor Manager','+96648007001','+96648007002',6,398],
            [$hb[2],$cat[5],'Al Eiman Royal Hotel','Madinah',4,'Sultan Road, Central Madinah','Sultan Road, Central Madinah, Al Anbariyah District 42311','42311','Spacious apartment-style rooms in central Madinah with full kitchen facilities and stunning city views. Ideal for families on extended stays, with free WiFi and 24-hour concierge.','Eiman Manager','+96648008001','+96648008002',7,376],
            [$hb[2],$cat[1],'Hotel Raha Madinah','Madinah',3,'Sayed Al Shuhada Street','Sayed Al Shuhada Street, Near Prophet\'s Mosque, Madinah 42311','42311','Clean and affordable hotel near the Prophet\'s Mosque, ideal for pilgrims seeking comfort on a budget. Offers air-conditioned rooms, free WiFi and daily housekeeping service.','Raha Reception','+96648009001','+96648009002',8,334],
            [$hb[2],$cat[1],'Madinah Economy Hotel','Madinah',2,'Sayed Shuhada Street','Sayed Shuhada Street, Near Al-Masjid An-Nabawi, Madinah 42311','42311','Economical accommodation in Madinah providing essential comforts for budget travelers. Clean rooms with air conditioning, private bathrooms and free WiFi, within walking distance of the Prophet\'s Mosque.','Economy Mgr','+96648010001','+96648010002',9,298],

            // =================================================================
            // RABIGH — HB3: Siti Rahmawati (viewed sedang, rating 3-4)
            // =================================================================
            [$hb[3],$cat[3],'Rabigh Grand Palace Hotel','Rabigh',4,'King Faisal Street, Rabigh','King Faisal Street, Central Rabigh, Makkah Province 21911','21911','Premier hotel in Rabigh offering elegant accommodation with Red Sea views. Features spacious rooms, an outdoor swimming pool, a restaurant and easy access to local attractions.','Rabigh Palace GM','+96626001001','+96626001002',0,187],
            [$hb[3],$cat[2],'Rabigh Beach Boutique','Rabigh',4,'Coastal Road, Rabigh Beach Area','Coastal Road, Rabigh Beach Area, Makkah Province 21911','21911','Charming boutique hotel on the Red Sea coast offering beautiful beach access and water sports activities. Features stylishly designed rooms, a seafood restaurant and relaxing beachfront amenities.','Rabigh Manager','+96626002001','+96626002002',1,172],
            [$hb[3],$cat[2],'Al Nakheel Boutique Rabigh','Rabigh',4,'Al Nakheel Road, Rabigh','Al Nakheel Road, Al Nakheel District, Rabigh 21911','21911','Modern boutique hotel surrounded by palm gardens in Rabigh. Features contemporary rooms with private balconies, a rooftop restaurant and a fully equipped fitness center.','Nakheel Manager','+96626003001','+96626003002',2,165],
            [$hb[3],$cat[5],'Rabigh Comfort Suites','Rabigh',3,'Red Sea Road, Rabigh','King Faisal Street, Red Sea Road, Rabigh, Makkah Province 21911','21911','Comfortable suite hotel near the Red Sea coast with spacious kitchenette suites, a swimming pool and free parking. Ideal for families and extended stays.','Rabigh Suites','+96626004001','+96626004002',3,158],
            [$hb[3],$cat[5],'Rabigh Furnished Apartments','Rabigh',3,'Al Hamra Street, Rabigh','Al Hamra Street, Central Rabigh, Makkah Province 21911','21911','Fully furnished apartment-hotel in Rabigh ideal for long-stay guests. Features complete kitchen facilities, laundry service, free WiFi and a 24-hour security service.','Rabigh Apts Mgr','+96626005001','+96626005002',4,143],
            [$hb[3],$cat[1],'Crystal Blue Hotel Rabigh','Rabigh',3,'The General Street, Rabigh','The General Street, Central Rabigh 21911','21911','Comfortable budget hotel in Rabigh offering clean rooms with essential amenities. Features free WiFi, a restaurant, private parking and easy access to the Red Sea coastline.','Crystal Blue Mgr','+96626006001','+96626006002',5,134],
            [$hb[3],$cat[1],'Rabigh Park Hotel','Rabigh',3,'King Faisal Road, Rabigh','King Faisal Road, Central Rabigh, Makkah Province 21911','21911','Well-located budget hotel in Rabigh with clean comfortable rooms, free WiFi and a restaurant. Provides shuttle service to local attractions and the Red Sea beach.','Rabigh Park Mgr','+96626007001','+96626007002',6,128],
            [$hb[3],$cat[1],'Rabigh Tower Hotel','Rabigh',3,'The General Street, Rabigh','The General Street, Central Rabigh 21577','21577','Affordable tower hotel in Rabigh with panoramic city views. Offers clean rooms, satellite TV, free WiFi, a restaurant and easy access to shopping areas.','Rabigh Tower Mgr','+96626008001','+96626008002',7,119],
            [$hb[3],$cat[1],'Dorar Rabigh Hotel Apartments','Rabigh',3,'King Abdullah Road, Rabigh Marjaniya','King Abdullah Road Behind Al-Sharq Station, Rabigh Marjaniya 25757','25757','Budget apartment-hotel in Rabigh Marjaniya area offering self-contained units with kitchen facilities. Ideal for transit guests and budget travelers with free parking.','Dorar Rabigh Mgr','+96626009001','+96626009002',8,112],
            [$hb[3],$cat[1],'Al Muhaidib Residential Rabigh','Rabigh',3,'King Faisal Street, Rabigh','King Faisal Street 25735, Rabigh, Makkah Province','25735','Simple residential-style hotel in Rabigh providing comfortable rooms with essential amenities, free WiFi and a 24-hour reception. Suitable for business travelers and pilgrims in transit.','Muhaidib Mgr','+96626010001','+96626010002',9,98],

            // =================================================================
            // MASTURAH — HB4: Omar Al-Zahrani (viewed sedang, rating 3-4)
            // =================================================================
            [$hb[4],$cat[3],'Al Masturah Grand Hotel','Masturah',4,'Masturah Main Avenue','Masturah Main Avenue, Masturah, Makkah Province 21921','21921','Grand upscale hotel in Masturah offering premium rooms, conference facilities and excellent dining. Features a full-service spa, a rooftop pool and dedicated business facilities.','Masturah Grand','+96627001001','+96627001002',0,176],
            [$hb[4],$cat[5],'Masturah Suites Hotel','Masturah',4,'Masturah Town Center, Main Road','Masturah Town Center, Main Road, Makkah Province 21921','21921','Modern suite-style hotel in Masturah offering spacious rooms with kitchenette and family-friendly facilities. Features a restaurant, swimming pool and free private parking.','Masturah GM','+96627002001','+96627002002',1,163],
            [$hb[4],$cat[2],'Masturah Bay Boutique','Masturah',4,'Bay Road, Masturah Coast','Bay Road, Masturah Coastal Area, Makkah Province 21921','21921','Charming boutique hotel on the Masturah coastline offering stunning sea views and personalized service. Features tastefully designed rooms, a seafood restaurant and water sports facilities.','Masturah Bay Mgr','+96627003001','+96627003002',2,154],
            [$hb[4],$cat[2],'Masturah Pearl Boutique','Masturah',3,'Pearl Street, Masturah','Pearl Street, Central Masturah, Makkah Province 21921','21921','Elegant boutique hotel in central Masturah with uniquely decorated rooms inspired by local heritage. Features a rooftop terrace with sea views, a lounge and free WiFi.','Pearl Boutique Mgr','+96627004001','+96627004002',3,148],
            [$hb[4],$cat[1],'Masturah Coast Inn','Masturah',3,'Coastal Highway, Masturah','Coastal Highway, Masturah, Makkah Province 21921','21921','Affordable inn near the Masturah coast with comfortable rooms and friendly service. Provides free WiFi, air conditioning and a 24-hour front desk.','Coast Inn Mgr','+96627005001','+96627005002',4,132],
            [$hb[4],$cat[1],'Masturah Central Hotel','Masturah',3,'Central Street, Masturah','Central Street, Masturah Town, Makkah Province 21921','21921','Conveniently located budget hotel in central Masturah. Offers clean rooms, essential amenities, free WiFi and easy access to local markets and restaurants.','Central Hotel Mgr','+96627006001','+96627006002',5,124],
            [$hb[4],$cat[1],'Al Nuzha Hotel Masturah','Masturah',3,'Al Nuzha District, Masturah','Al Nuzha District, Masturah, Makkah Province 21921','21921','Simple and clean budget accommodation in the Al Nuzha district of Masturah. Features air-conditioned rooms, satellite TV, free WiFi and a 24-hour reception.','Nuzha Mgr','+96627007001','+96627007002',6,118],
            [$hb[4],$cat[5],'Masturah Furnished Villas','Masturah',3,'Villa Road, Masturah','Villa Road, Masturah Residential Area, Makkah Province 21921','21921','Self-contained furnished villas in a quiet residential area of Masturah. Ideal for families seeking privacy with full kitchen facilities, a private garden and free parking.','Villas Mgr','+96627008001','+96627008002',7,109],
            [$hb[4],$cat[1],'Masturah Rest House','Masturah',2,'Highway Road, Masturah','Highway Road, Masturah, Makkah Province 21921','21921','Convenient highway rest house in Masturah offering basic clean accommodation for transit travelers. Provides essential amenities, free WiFi and ample parking space.','Rest House Mgr','+96627009001','+96627009002',8,97],
            [$hb[4],$cat[1],'Masturah Budget Stay','Masturah',2,'Old Market Road, Masturah','Old Market Road, Masturah, Makkah Province 21921','21921','No-frills budget accommodation in Masturah near the old market. Clean rooms with essential amenities suitable for short stays and budget travelers.','Budget Stay Mgr','+96627010001','+96627010002',9,88],

            // =================================================================
            // AL HAWIYAH — HB5: Fatimah Al-Ghamdi (viewed rendah, rating 2-4)
            // =================================================================
            [$hb[5],$cat[2],'Velar Inn Hotel Al Hawiyah','Al-Hawiyah',4,'Airport Road, Al Hawiyah, Taif','Airport Road, Al Hawiyah, Taif, Makkah Province 21944','21944','Velar Inn Hotel provides easy access to local attractions, dining and entertainment options. Features modern rooms with contemporary amenities, a restaurant and 24-hour concierge service.','Velar Inn GM','+96628001001','+96628001002',0,168],
            [$hb[5],$cat[2],'Emaar Grand Hotel Al Hawiyah','Al-Hawiyah',4,'Abraj Al Bait Complex, Al Hawiyah','Abraj Al Bait Complex, King Abdel Aziz Endowment, Al Hawiyah 15121','15121','Modern and elegant boutique hotel in Al Hawiyah offering comfortable accommodation with well-appointed rooms and contemporary amenities. Convenient location near government departments.','Emaar Grand Mgr','+96628002001','+96628002002',1,154],
            [$hb[5],$cat[2],'Al Hawiyah Boutique Suites','Al-Hawiyah',3,'Main Road, Al Hawiyah','Main Road, Central Al Hawiyah, Taif Province 21944','21944','Stylish boutique suites in Al Hawiyah offering a blend of modern comfort and local hospitality. Features spacious rooms with kitchenette, free WiFi and a 24-hour reception.','Boutique Suites Mgr','+96628003001','+96628003002',2,143],
            [$hb[5],$cat[1],'Al Hawiyah Rest House','Al-Hawiyah',3,'Highway 40, Al Hawiyah','Highway 40, Al Hawiyah, Taif Province 21533','21533','Convenient highway stopover accommodation with basic amenities, ideal for road travelers. Clean rooms with private bathrooms, free WiFi and ample parking space.','Hawiyah Staff','+96628004001','+96628004002',3,132],
            [$hb[5],$cat[5],'Al Hawiyah Furnished Apartments','Al-Hawiyah',3,'Al Rawdah Street, Al Hawiyah','Al Rawdah Street, Al Hawiyah, Taif Province 21533','21533','Fully furnished apartments in Al Hawiyah ideal for extended stays. Features complete kitchen facilities, laundry service, free WiFi and a family-friendly environment.','Hawiyah Apts Mgr','+96628005001','+96628005002',4,124],
            [$hb[5],$cat[1],'Radiha Hotel Suites Al Hawiyah','Al-Hawiyah',3,'As Sail Road 1, Al Hawiyah','As Sail Road 1, 26578 Al Hawiyah, Saudi Arabia','26578','Radiha hotel suites provides easy access to local attractions, dining and entertainment. Features comfortable rooms, a restaurant and essential amenities for a pleasant stay.','Radiha Mgr','+96628006001','+96628006002',5,118],
            [$hb[5],$cat[1],'Abraj Al Taif Furnished','Al-Hawiyah',3,'Airport Road 6300, Al Hawiyah','Airport Road 6300, 26576 Al Hawiyah, Saudi Arabia','26576','Abraj Al Taif Furnished provides easy access to local attractions, dining and entertainment. Welcoming atmosphere with attentive service and comfortable furnished rooms.','Abraj Taif Mgr','+96628007001','+96628007002',6,109],
            [$hb[5],$cat[1],'Kol Alayam Hotel Al Hawiyah','Al-Hawiyah',3,'King Faisal Road, Al Hawiyah','King Faisal Road, Al Sharayaa, Al Hawiyah 21955','21955','Kol Alayam Hotel features air-conditioned rooms with satellite flat-screen TV. With free WiFi, offers room service and 24-hour front desk. Clean and comfortable accommodation.','Kol Alayam Mgr','+96628008001','+96628008002',7,98],
            [$hb[5],$cat[1],'Al Adl Hotel Al Hawiyah','Al-Hawiyah',2,'King Faisal Road, Al Hawiyah','King Faisal Road, 21955 Al Hawiyah, Saudi Arabia','21955','Al Adl Hotel provides affordable accommodation with clean rooms and basic amenities. Friendly staff, free WiFi and easy access to local transportation.','Al Adl Mgr','+96628009001','+96628009002',8,87],
            [$hb[5],$cat[1],'Al Hawiyah Budget Inn','Al-Hawiyah',2,'Central Al Hawiyah, Block 3','Central Al Hawiyah, Block 3, Taif Province 21533','21533','Simple and clean budget accommodation in Al Hawiyah suitable for short stays. Provides basic amenities, free WiFi and 24-hour front desk service.','Hawiyah Budget','+96628010001','+96628010002',9,76],

            // =================================================================
            // AL HUDA — HB6: Hassan Al-Qahtani (viewed rendah, rating 2-4)
            // =================================================================
            [$hb[6],$cat[3],'M Hotel Al Huda by Millennium','Al-Huda',4,'2771 Ibrahim Al Khalil St, Al Huda','2771 Ibrahim Al Khalil St, Al Taqwa, Al Huda 21955','21955','M Hotel Al Huda by Millennium provides easy access to local attractions, dining and entertainment. Features modern rooms, a restaurant and top-class service for business and leisure travelers.','M Hotel GM','+96629001001','+96629001002',0,156],
            [$hb[6],$cat[3],'Al Kiswah Towers Hotel Al Huda','Al-Huda',4,'At Taysir, Al Qashla, Al Huda','At Taysir, Al Qashla, Al Huda, Makkah 2077','24231','Al Kiswah Towers Hotel provides modern accommodation with free WiFi and comfortable rooms. Features a restaurant, 24-hour front desk and easy access to local transport links.','Kiswah Towers GM','+96629002001','+96629002002',1,143],
            [$hb[6],$cat[2],'Dar Raies Hotel Al Huda','Al-Huda',4,'Qasr Al Diyafah Road, Al Huda','2227 Qasr Al Diyafah Road, An Nuzhah, Al Huda 24221','24221','Dar Raies boutique hotel offers elegant rooms with modern furnishings in Al Huda. Features a restaurant, business facilities, free WiFi and personalized guest services.','Dar Raies Mgr','+96629003001','+96629003002',2,134],
            [$hb[6],$cat[2],'Al Huda Boutique Inn','Al-Huda',3,'Main Boulevard, Al Huda','Main Boulevard, Al Huda District, Makkah Province 21955','21955','Charming boutique inn in Al Huda offering uniquely decorated rooms with warm hospitality. Features a rooftop terrace, a lounge area and free WiFi.','Huda Boutique Mgr','+96629004001','+96629004002',3,124],
            [$hb[6],$cat[5],'Al Huda Furnished Suites','Al-Huda',3,'Al Huda Center, Main Road','Al Huda Center, Main Road, Makkah Province 21955','21955','Comfortable furnished suites in Al Huda ideal for families and extended stays. Features fully equipped kitchens, spacious living areas and free private parking.','Huda Suites Mgr','+96629005001','+96629005002',4,116],
            [$hb[6],$cat[1],'Al Huda Inn','Al-Huda',3,'Main Street, Al Huda District','Main Street, Al Huda District, Makkah Province 21955','21955','Simple and clean accommodation in Al Huda, perfect for travelers passing through the region. Provides comfortable rooms, free WiFi and 24-hour front desk.','Huda Reception','+96629006001','+96629006002',5,108],
            [$hb[6],$cat[1],'Al Huda Central Hotel','Al-Huda',3,'Central Road, Al Huda','Central Road, Al Huda, Makkah Province 21955','21955','Conveniently located budget hotel in the center of Al Huda. Offers clean rooms with essential amenities, satellite TV, free WiFi and a restaurant.','Huda Central Mgr','+96629007001','+96629007002',6,99],
            [$hb[6],$cat[1],'Al Huda Transit Hotel','Al-Huda',2,'Highway Junction, Al Huda','Highway Junction, Al Huda, Makkah Province 21955','21955','Budget transit hotel at the Al Huda highway junction, ideal for overnight stays. Clean rooms with basic amenities, free WiFi and ample parking.','Transit Hotel Mgr','+96629008001','+96629008002',7,89],
            [$hb[6],$cat[1],'Al Noor Inn Al Huda','Al-Huda',2,'Al Noor Street, Al Huda','Al Noor Street, Al Huda District, Makkah Province 21955','21955','Affordable inn in Al Huda providing clean basic accommodation. Features air-conditioned rooms, free WiFi and a 24-hour reception for a comfortable short stay.','Noor Inn Mgr','+96629009001','+96629009002',8,79],
            [$hb[6],$cat[1],'Al Huda Budget Stay','Al-Huda',2,'Block 5, Al Huda','Block 5, Central Al Huda, Makkah Province 21955','21955','No-frills budget accommodation in Al Huda suitable for transit travelers and pilgrims. Clean rooms with essential amenities and friendly 24-hour staff.','Huda Budget Mgr','+96629010001','+96629010002',9,68],

            // =================================================================
            // JURANAH — HB7: Noor Al-Harbi (viewed rendah, rating 2-4)
            // =================================================================
            [$hb[7],$cat[2],'Al-Telal Tower Juranah','Juranah',4,'Mecca Alhaj St. Tower C, Juranah','Mecca Alhaj St. Tower C, Apartment 2318, Floor 17, Juranah 24224','24224','Al-Telal Tower features spacious furnished apartments in Juranah with modern amenities. Provides easy access to local attractions, free WiFi and 24-hour concierge service.','Al-Telal GM','+96630001001','+96630001002',0,148],
            [$hb[7],$cat[2],'Junnarah Boutique Inn','Juranah',4,'Old Market Street, Juranah','Old Market Street, Juranah, Makkah Province 21544','21544','Charming boutique inn in historic Juranah with traditional Arabic decor and warm local hospitality. Features uniquely decorated rooms, a rooftop terrace and a traditional restaurant.','Junnarah Mgr','+96630002001','+96630002002',1,136],
            [$hb[7],$cat[2],'Kol Alayam Hotel Juranah','Juranah',4,'King Faisal Road, Juranah','King Faisal Road 4060, ASH Shara\'i District, Juranah 21955','21955','Kol Alayam Hotel Juranah provides well-appointed rooms with modern amenities. Features a restaurant, free WiFi, 24-hour room service and a business center.','Kol Alayam Juranah','+96630003001','+96630003002',2,124],
            [$hb[7],$cat[5],'Al Adl Jewel Hotel Juranah','Juranah',4,'King Faisal Road, Juranah','King Faisal Road, 21955 Juranah, Saudi Arabia','21955','Al Adl Jewel Hotel offers furnished apartment-style rooms in Juranah. Features spacious rooms with full kitchen facilities, free WiFi and a 24-hour reception.','Al Adl GM','+96630004001','+96630004002',3,118],
            [$hb[7],$cat[1],'Juranah Central Hotel','Juranah',3,'Central Street, Juranah','Central Street, Juranah, Makkah Province 21544','21544','Conveniently located budget hotel in central Juranah. Provides clean rooms with essential amenities, free WiFi, satellite TV and easy access to local markets.','Juranah Central Mgr','+96630005001','+96630005002',4,109],
            [$hb[7],$cat[1],'Al Rawdah Hotel Juranah','Juranah',3,'Al Rawdah District, Juranah','Al Rawdah District, Juranah, Makkah Province 21544','21544','Simple and clean accommodation in the Al Rawdah district of Juranah. Features air-conditioned rooms, free WiFi, satellite TV and friendly 24-hour service.','Rawdah Mgr','+96630006001','+96630006002',5,98],
            [$hb[7],$cat[1],'Juranah Heritage Inn','Juranah',3,'Heritage Road, Juranah','Heritage Road, Old Town Juranah, Makkah Province 21544','21544','Cozy inn in the heritage area of Juranah offering rooms with traditional decor. Provides free WiFi, a local restaurant and a 24-hour front desk.','Heritage Inn Mgr','+96630007001','+96630007002',6,89],
            [$hb[7],$cat[1],'Al Safa Hotel Juranah','Juranah',2,'Al Safa Street, Juranah','Al Safa Street, Juranah, Makkah Province 21544','21544','Affordable budget hotel on Al Safa Street in Juranah. Clean rooms with basic amenities, free WiFi and convenient access to local transportation.','Al Safa Mgr','+96630008001','+96630008002',7,79],
            [$hb[7],$cat[1],'Juranah Budget Inn','Juranah',2,'Main Road, Juranah','Main Road, Juranah, Makkah Province 21544','21544','No-frills budget accommodation in Juranah suitable for short stays. Clean rooms with essential amenities and 24-hour front desk service.','Budget Inn Mgr','+96630009001','+96630009002',8,68],
            [$hb[7],$cat[1],'Al Hilal Hotel Juranah','Juranah',2,'Block 2, Juranah','Block 2, Central Juranah, Makkah Province 21544','21544','Simple and affordable accommodation in Juranah for transit travelers and budget guests. Provides clean rooms, free WiFi and friendly service.','Al Hilal Mgr','+96630010001','+96630010002',9,57],
        ];

        // =====================================================================
        // 4. INSERT HOTELS + RELASI
        // =====================================================================
        foreach ($hotelsData as $h) {
            $hotelId = DB::table('hotel')->insertGetId([
                'id_hotel_business' => $h[0],
                'id_hotel_category' => $h[1],
                'hotel_id_bdc'      => null,
                'type_hotel'        => 1,
                'property_name'     => $h[2],
                'profile_icon'      => $imgs[$h[12]],
                'description'       => $h[8],
                'star_rating'       => $h[4],
                'contact_name'      => $h[9],
                'phone'             => $h[10],
                'alternative_phone' => $h[11],
                'multiple_hotel'    => 0,
                'street_address'    => $h[5],
                'street_address2'   => $h[6],
                'country'           => 'Saudi Arabia',
                'city'              => $h[3],
                'postcode'          => $h[7],
                'viewed'            => $h[13],
                'draft'             => 0,
                'status'            => 1,
                'featured_status'   => $h[13] >= 300 ? 1 : 0,
                'soft_delete'       => 0,
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);

            // HOTEL FACILITIES
            DB::table('hotel_facilities')->insert([
                'id_hotel'        => $hotelId,
                'parking'         => collect(['Free Parking', 'Paid Parking', 'Valet Parking', null])->random(),
                'breakfast'       => collect(['Included', 'Available', null])->random(),
                'breakfast_price' => rand(0, 1) ? rand(10, 50) * 1.0 : 0,
                'languages'       => 'Arabic, English, Indonesian',
                'facilities'      => 'WiFi, Air Conditioning, 24-Hour Front Desk, Elevator, Laundry Service, Prayer Room',
                'soft_delete'     => 0,
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);

            // HOTEL LAYOUTS (3 tipe kamar)
            $roomTypes = [
                ['Standard Room', 'Standard', rand(10, 20), rand(20, 28), rand(1, 3), rand(80,  150)],
                ['Deluxe Room',   'Deluxe',   rand(8,  15), rand(28, 36), rand(2, 4), rand(150, 280)],
                ['Suite Room',    'Suite',    rand(3,   8), rand(40, 60), rand(2, 6), rand(280, 500)],
            ];

            foreach ($roomTypes as $rt) {
                $layoutId = DB::table('hotel_layout')->insertGetId([
                    'id_hotel'       => $hotelId,
                    'room_name'      => $rt[0],
                    'room_type'      => $rt[1],
                    'number_of_room' => $rt[2],
                    'smoking_policy' => collect(['No Smoking', 'Smoking Allowed', 'Smoking Room Available'])->random(),
                    'guest_count'    => $rt[4],
                    'room_size'      => $rt[3] . ' sqm',
                    'price'          => $rt[5] * 1.0,
                    'soft_delete'    => 0,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ]);

                // HOTEL BED
                DB::table('hotel_bed')->insert([
                    'id_hotel_layout' => $layoutId,
                    'bed_type'        => collect(['Single Bed', 'Double Bed', 'Queen Bed', 'King Bed', 'Twin Bed'])->random(),
                    'amount'          => rand(1, 2),
                    'soft_delete'     => 0,
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ]);

                // HOTEL AMENITIES
                $amenitiesList = [
                    'Free WiFi', 'Air Conditioning', 'Flat-screen TV', 'Mini Bar',
                    'Safe Box', 'Hair Dryer', 'Bathrobe', 'Room Service',
                    'Balcony', 'City View', 'Blackout Curtains', 'Coffee Maker',
                    'Prayer Mat', 'Qibla Direction', 'Islamic Channel', 'Bidet',
                ];
                foreach (collect($amenitiesList)->shuffle()->take(rand(5, 8)) as $amenity) {
                    DB::table('hotel_amenities')->insert([
                        'id_hotel'        => $hotelId,
                        'id_hotel_layout' => $layoutId,
                        'extra_bed'       => rand(0, 1),
                        'amenities_name'  => $amenity,
                        'soft_delete'     => 0,
                        'created_at'      => $now,
                        'updated_at'      => $now,
                    ]);
                }

                // HOTEL AVAILABILITY (30 hari ke depan)
                for ($day = 0; $day < 30; $day++) {
                    $totalRoom = $rt[2];
                    $booked    = rand(0, (int)($totalRoom * 0.7));
                    DB::table('hotel_availability')->insert([
                        'id_hotel_layout'  => $layoutId,
                        'total_room'       => $totalRoom,
                        'booked'           => $booked,
                        'status_available' => ($totalRoom - $booked) > 0 ? 1 : 0,
                        'date'             => Carbon::now()->addDays($day)->toDateString(),
                        'price'            => ($rt[5] + rand(-10, 20)) * 1.0,
                        'soft_delete'      => 0,
                        'created_at'       => $now,
                        'updated_at'       => $now,
                    ]);
                }
            }
        }

        $this->command->info('');
        $this->command->info('✅ HotelSeeder selesai!');
        $this->command->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
        $this->command->info('  5     hotel categories');
        $this->command->info('  7     hotel_business accounts (1 per kota)');
        $this->command->info('         password semua: Password123!');
        $this->command->info('  70    hotels (10 per hotel_business)');
        $this->command->info('         Makkah   (10) viewed 312-498 ⭐⭐⭐⭐⭐');
        $this->command->info('         Madinah  (10) viewed 298-492 ⭐⭐⭐⭐⭐');
        $this->command->info('         Rabigh   (10) viewed 98-187  ⭐⭐⭐');
        $this->command->info('         Masturah (10) viewed 88-176  ⭐⭐⭐');
        $this->command->info('         Al Hawiyah(10) viewed 76-168 ⭐⭐⭐');
        $this->command->info('         Al Huda  (10) viewed 68-156  ⭐⭐');
        $this->command->info('         Juranah  (10) viewed 57-148  ⭐⭐');
        $this->command->info('  210   hotel layouts (Standard/Deluxe/Suite)');
        $this->command->info('  210   hotel facilities');
        $this->command->info('  210   hotel bed entries');
        $this->command->info('  ~1260 hotel amenities');
        $this->command->info('  6300  hotel availability (30 hari ke depan)');
        $this->command->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
    }
}
