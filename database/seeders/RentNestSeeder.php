<?php

namespace Database\Seeders;

use App\Models\BookingRequest;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\RentPayment;
use App\Models\RentRecord;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RentNestSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Single Owner Account
        User::updateOrCreate(
            ['email' => 'admin@rentnex.demo'],
            [
                'name' => 'Shivakumar T K',
                'mobile' => '9842392135',
                'role' => 'owner',
                'password' => Hash::make('rentnex123'),
            ]
        );

        // 2. Demo Customer Account
        $customer = User::updateOrCreate(
            ['email' => 'demo@nexrms.in'],
            [
                'name' => 'Karthik Subramanian',
                'mobile' => '9876543210',
                'role' => 'customer',
                'password' => Hash::make('password123'),
            ]
        );

        $customer2 = User::updateOrCreate(
            ['email' => 'arjun.mehta@example.com'],
            [
                'name' => 'Arjun Mehta',
                'mobile' => '9845123456',
                'role' => 'customer',
                'password' => Hash::make('password123'),
            ]
        );

        if (Property::count() > 0) {
            return;
        }

        // 3. Properties (unified portfolio shared by User Portal & Admin Portal)
        $propertiesData = [
            [
                'name' => 'Modern 2 BHK Apartment',
                'type' => 'Apartment',
                'location' => 'Anna Nagar, Madurai',
                'address' => 'Flat 302, Emerald Courtyard, 2nd Cross Street, Anna Nagar, Madurai, Tamil Nadu 625020',
                'monthly_rent' => 14000,
                'security_deposit' => 28000,
                'bedrooms' => 2,
                'bathrooms' => 2,
                'area_sqft' => 1050,
                'furnishing' => 'Semi-Furnished (Wardrobes, Modular Kitchen, Fans & Lights)',
                'status' => 'Rented',
                'is_featured' => true,
                'description' => 'A bright, well-ventilated 2 BHK apartment situated in a quiet residential pocket of Anna Nagar. Features spacious bedrooms with built-in wardrobes, a modular kitchen with utility balcony, and dedicated covered parking.',
                'amenities' => ['Covered Parking', 'Wi-Fi Ready', 'Air Conditioning', 'Lift Access', 'Power Backup', '24/7 Security'],
                'images' => [
                    'user/assets/images/prop-apartment-1.jpg',
                    'user/assets/images/prop-apartment-2.jpg',
                    'user/assets/images/prop-apartment-3.jpg',
                    'user/assets/images/hero-home.jpg',
                ],
            ],
            [
                'name' => 'Spacious 3 BHK House',
                'type' => 'House',
                'location' => 'KK Nagar, Madurai',
                'address' => 'No. 18, Lotus Avenue, KK Nagar East, Madurai, Tamil Nadu 625020',
                'monthly_rent' => 18000,
                'security_deposit' => 36000,
                'bedrooms' => 3,
                'bathrooms' => 3,
                'area_sqft' => 1650,
                'furnishing' => 'Semi-Furnished (Wardrobes, Geysers, Chimney & Curtains)',
                'status' => 'Available',
                'is_featured' => true,
                'description' => 'An expansive 3 BHK family residence with a sunlit front porch, private driveway, and serene garden frontage. Close to top schools, supermarkets, and hospitals in KK Nagar with uninterrupted water supply and inverter backup.',
                'amenities' => ['Covered Parking', 'Garden Lawn', 'Power Backup', 'Modular Kitchen', '24/7 Water Supply', 'Pet Friendly'],
                'images' => [
                    'user/assets/images/prop-house-1.jpg',
                    'user/assets/images/prop-villa-1.jpg',
                    'user/assets/images/hero-home.jpg',
                    'user/assets/images/prop-apartment-1.jpg',
                ],
            ],
            [
                'name' => 'Cozy 1 BHK Apartment',
                'type' => 'Apartment',
                'location' => 'SS Colony, Madurai',
                'address' => 'Flat 104, Sagewood Residency, Bypass Road, SS Colony, Madurai, Tamil Nadu 625016',
                'monthly_rent' => 9500,
                'security_deposit' => 19000,
                'bedrooms' => 1,
                'bathrooms' => 1,
                'area_sqft' => 620,
                'furnishing' => 'Semi-Furnished (Kitchen Cabinets, Bed Frame & Ceiling Fans)',
                'status' => 'Rented',
                'is_featured' => false,
                'description' => 'Thoughtfully planned 1 BHK apartment offering comfort and affordability just minutes from Bypass Road transit corridors. Includes a sunlit living area, airy balcony, and secure two-wheeler parking.',
                'amenities' => ['Two-Wheeler Parking', '24/7 Security', 'Balcony', '24/7 Water Supply', 'Wi-Fi Ready'],
                'images' => [
                    'user/assets/images/prop-apartment-3.jpg',
                    'user/assets/images/prop-apartment-1.jpg',
                    'user/assets/images/prop-apartment-2.jpg',
                ],
            ],
            [
                'name' => 'Luxury 3 BHK Garden Villa',
                'type' => 'Villa',
                'location' => 'Thirunagar, Madurai',
                'address' => 'Villa 7, Willow Crest Enclave, Thirunagar, Madurai, Tamil Nadu 625006',
                'monthly_rent' => 26000,
                'security_deposit' => 52000,
                'bedrooms' => 3,
                'bathrooms' => 3,
                'area_sqft' => 2100,
                'furnishing' => 'Fully Furnished (Sofa Set, Beds, ACs, Fridge & Washing Machine)',
                'status' => 'Rented',
                'is_featured' => false,
                'description' => 'An upscale independent villa surrounded by landscaped greenery and a private courtyard. Designed with high ceilings, natural stone accents, premium kitchen fittings, and a serene terrace sit-out.',
                'amenities' => ['Covered Parking', 'Garden Lawn', 'Air Conditioning', 'Modular Kitchen', '24/7 Security', 'Power Backup'],
                'images' => [
                    'user/assets/images/prop-villa-1.jpg',
                    'user/assets/images/hero-home.jpg',
                    'user/assets/images/prop-house-1.jpg',
                ],
            ],
            [
                'name' => '2 BHK Independent House',
                'type' => 'Independent House',
                'location' => 'Tallakulam, Madurai',
                'address' => 'No. 9, Parkside Lane, Tallakulam, Madurai, Tamil Nadu 625002',
                'monthly_rent' => 15000,
                'security_deposit' => 30000,
                'bedrooms' => 2,
                'bathrooms' => 2,
                'area_sqft' => 1200,
                'furnishing' => 'Unfurnished (Lights, Fans & Basic Kitchen Counter Included)',
                'status' => 'Available',
                'is_featured' => true,
                'description' => 'A peaceful 2 BHK independent ground-floor home in the heart of Tallakulam. Features a spacious hall, separate dining area, private terrace access, and zero shared walls.',
                'amenities' => ['Covered Parking', 'Balcony', '24/7 Water Supply', 'Power Backup', 'Pet Friendly'],
                'images' => [
                    'user/assets/images/prop-house-1.jpg',
                    'user/assets/images/prop-apartment-2.jpg',
                    'user/assets/images/prop-villa-1.jpg',
                ],
            ],
            [
                'name' => 'Contemporary Studio Suite',
                'type' => 'Studio',
                'location' => 'Mattuthavani, Madurai',
                'address' => 'Studio 205, Silverline Suites, Ring Road, Mattuthavani, Madurai, Tamil Nadu 625107',
                'monthly_rent' => 8500,
                'security_deposit' => 17000,
                'bedrooms' => 1,
                'bathrooms' => 1,
                'area_sqft' => 480,
                'furnishing' => 'Fully Furnished (Queen Bed, Study Desk, Wardrobe & Induction)',
                'status' => 'Rented',
                'is_featured' => false,
                'description' => 'Smartly designed furnished studio apartment tailored for solo professionals and postgraduate students. Includes a dedicated work-from-home nook and fast fiber internet provision.',
                'amenities' => ['Two-Wheeler Parking', 'Wi-Fi Ready', 'Air Conditioning', 'Lift Access', '24/7 Security'],
                'images' => [
                    'user/assets/images/prop-apartment-2.jpg',
                    'user/assets/images/prop-apartment-1.jpg',
                ],
            ],
            [
                'name' => 'Skyline 3 BHK Apartment',
                'type' => 'Apartment',
                'location' => 'Race Course Road, Coimbatore',
                'address' => 'Flat 501, Parkview Heights, Race Course Road, Coimbatore, Tamil Nadu 641018',
                'monthly_rent' => 22000,
                'security_deposit' => 44000,
                'bedrooms' => 3,
                'bathrooms' => 3,
                'area_sqft' => 1580,
                'furnishing' => 'Semi-Furnished (A/C in Master Bedroom, Wardrobes & Modular Kitchen)',
                'status' => 'Available',
                'is_featured' => true,
                'description' => 'Premium 3 BHK apartment overlooking tree-lined Race Course Road. Boasts a wide wraparound balcony, cross-ventilated rooms, generator backup, and proximity to parks and cafes.',
                'amenities' => ['Covered Parking', 'Balcony', 'Lift Access', 'Power Backup', 'Air Conditioning', '24/7 Security'],
                'images' => [
                    'user/assets/images/prop-apartment-3.jpg',
                    'user/assets/images/hero-home.jpg',
                    'user/assets/images/prop-apartment-1.jpg',
                    'user/assets/images/prop-apartment-2.jpg',
                ],
            ],
            [
                'name' => '2 BHK Timberline Duplex',
                'type' => 'Independent House',
                'location' => 'RS Puram, Coimbatore',
                'address' => 'No. 14B, Cedar Street, RS Puram, Coimbatore, Tamil Nadu 641002',
                'monthly_rent' => 17000,
                'security_deposit' => 34000,
                'bedrooms' => 2,
                'bathrooms' => 2,
                'area_sqft' => 1320,
                'furnishing' => 'Semi-Furnished (Wardrobes, TV Unit, Modular Kitchen & Geysers)',
                'status' => 'Rented',
                'is_featured' => false,
                'description' => 'Stylish two-level duplex home featuring warm timber finishes, double-height living windows, and a small paved front patio. Minutes from shopping hubs and schools in RS Puram.',
                'amenities' => ['Covered Parking', 'Modular Kitchen', '24/7 Water Supply', 'Power Backup', '24/7 Security'],
                'images' => [
                    'user/assets/images/prop-villa-1.jpg',
                    'user/assets/images/prop-house-1.jpg',
                ],
            ],
            [
                'name' => '4 BHK Executive Courtyard Villa',
                'type' => 'Villa',
                'location' => 'Velachery, Chennai',
                'address' => 'Villa 3, Meadow Grove, 100 Feet Bypass Road, Velachery, Chennai, Tamil Nadu 600042',
                'monthly_rent' => 32000,
                'security_deposit' => 64000,
                'bedrooms' => 4,
                'bathrooms' => 4,
                'area_sqft' => 2550,
                'furnishing' => 'Fully Furnished (Complete Living, Dining, 4 Beds & Appliances)',
                'status' => 'Available',
                'is_featured' => true,
                'description' => 'An executive 4 BHK villa offering abundant living space for large families or corporate leases. Includes a manicured courtyard, home office room, dual car parking, and full power backup.',
                'amenities' => ['Covered Parking', 'Garden Lawn', 'Air Conditioning', 'Power Backup', 'Modular Kitchen', '24/7 Security'],
                'images' => [
                    'user/assets/images/hero-home.jpg',
                    'user/assets/images/prop-villa-1.jpg',
                    'user/assets/images/prop-house-1.jpg',
                    'user/assets/images/prop-apartment-3.jpg',
                ],
            ],
            [
                'name' => '2 BHK Greenview Apartment',
                'type' => 'Apartment',
                'location' => 'Adyar, Chennai',
                'address' => 'Flat 202, Banyan Terrace, Gandhi Nagar, Adyar, Chennai, Tamil Nadu 600020',
                'monthly_rent' => 19500,
                'security_deposit' => 39000,
                'bedrooms' => 2,
                'bathrooms' => 2,
                'area_sqft' => 1120,
                'furnishing' => 'Semi-Furnished (Split A/Cs, Wardrobes & Kitchen Chimney)',
                'status' => 'Available',
                'is_featured' => false,
                'description' => 'Tastefully maintained 2 BHK home nestled on a quiet tree-canopied street in Adyar with lift access, covered parking, and inverter backup.',
                'amenities' => ['Covered Parking', 'Lift Access', 'Air Conditioning', 'Balcony', 'Power Backup', '24/7 Security'],
                'images' => [
                    'user/assets/images/prop-apartment-1.jpg',
                    'user/assets/images/prop-apartment-3.jpg',
                ],
            ],
            [
                'name' => '1 BHK Garden View Residence',
                'type' => 'Apartment',
                'location' => 'Villapuram, Madurai',
                'address' => 'Flat 108, Olive Enclave, Villapuram Main Road, Madurai, Tamil Nadu 625012',
                'monthly_rent' => 9000,
                'security_deposit' => 18000,
                'bedrooms' => 1,
                'bathrooms' => 1,
                'area_sqft' => 680,
                'furnishing' => 'Unfurnished (Ceiling Fans, LED Lighting & Kitchen Sink Counter)',
                'status' => 'Available',
                'is_featured' => false,
                'description' => 'Clean, affordable 1 BHK flat with ample daylight and courtyard views. Great connectivity to shopping centers and public transport with transparent monthly terms.',
                'amenities' => ['Two-Wheeler Parking', '24/7 Water Supply', 'Balcony', '24/7 Security'],
                'images' => [
                    'user/assets/images/prop-apartment-2.jpg',
                    'user/assets/images/prop-apartment-3.jpg',
                ],
            ],
            [
                'name' => '3 BHK Sunlit Duplex House',
                'type' => 'House',
                'location' => 'Saravanampatti, Coimbatore',
                'address' => 'No. 22, Fernwood Park, Saravanampatti, Coimbatore, Tamil Nadu 641035',
                'monthly_rent' => 21000,
                'security_deposit' => 42000,
                'bedrooms' => 3,
                'bathrooms' => 3,
                'area_sqft' => 1740,
                'furnishing' => 'Semi-Furnished (Modular Kitchen, Wardrobes & Inverter)',
                'status' => 'Available',
                'is_featured' => false,
                'description' => 'Spacious 3 BHK duplex located close to major IT corridors in Saravanampatti. Features a landscaped front sit-out and modern modular kitchen.',
                'amenities' => ['Covered Parking', 'Power Backup', 'Modular Kitchen', 'Garden Lawn', 'Wi-Fi Ready', 'Pet Friendly'],
                'images' => [
                    'user/assets/images/prop-house-1.jpg',
                    'user/assets/images/prop-villa-1.jpg',
                ],
            ],
        ];

        $properties = [];
        foreach ($propertiesData as $index => $item) {
            $images = $item['images'];
            unset($item['images']);

            $prop = Property::create($item);
            $properties[$index + 1] = $prop;

            foreach ($images as $sortIdx => $imgPath) {
                PropertyImage::create([
                    'property_id' => $prop->id,
                    'image_path' => $imgPath,
                    'is_primary' => $sortIdx === 0,
                    'sort_order' => $sortIdx,
                ]);
            }
        }

        // 4. Active Tenants on the 5 Rented Properties (1, 3, 4, 6, 8)
        $tenantsSeed = [
            1 => [
                'property_id' => $properties[1]->id,
                'name' => 'Karthik Subramanian',
                'email' => 'karthik.s@example.com',
                'mobile' => '9840122310',
                'address' => '14, East Masi Street, Madurai 625001',
                'monthly_rent' => 14000,
                'security_deposit' => 28000,
                'start_date' => '2026-03-01',
                'duration' => '11 Months',
                'end_date' => '2027-01-31',
                'status' => 'Active',
            ],
            2 => [
                'property_id' => $properties[3]->id,
                'name' => 'Priya Dharshini',
                'email' => 'priya.d@example.com',
                'mobile' => '9789045123',
                'address' => '22, Bharathi Nagar, Tirunelveli 627002',
                'monthly_rent' => 9500,
                'security_deposit' => 19000,
                'start_date' => '2026-05-01',
                'duration' => '11 Months',
                'end_date' => '2027-03-31',
                'status' => 'Active',
            ],
            3 => [
                'property_id' => $properties[4]->id,
                'name' => 'Raghavendra Rao',
                'email' => 'raghav.rao@example.com',
                'mobile' => '9944278190',
                'address' => '78, West Boulevard Road, Trichy 620008',
                'monthly_rent' => 26000,
                'security_deposit' => 52000,
                'start_date' => '2026-01-15',
                'duration' => '24 Months',
                'end_date' => '2028-01-14',
                'status' => 'Active',
            ],
            4 => [
                'property_id' => $properties[6]->id,
                'name' => 'Ananya Krishnan',
                'email' => 'ananya.k@example.com',
                'mobile' => '9600133489',
                'address' => '5, Gandhi Puram 3rd Street, Coimbatore 641012',
                'monthly_rent' => 8500,
                'security_deposit' => 17000,
                'start_date' => '2026-08-01',
                'duration' => '11 Months',
                'end_date' => '2027-06-30',
                'status' => 'Active',
            ],
            5 => [
                'property_id' => $properties[8]->id,
                'name' => 'Vikramaditya Menon',
                'email' => 'vikram.m@example.com',
                'mobile' => '9894061204',
                'address' => '31, Avinashi Road, Peelamedu, Coimbatore 641004',
                'monthly_rent' => 17000,
                'security_deposit' => 34000,
                'start_date' => '2026-02-01',
                'duration' => '12 Months',
                'end_date' => '2027-01-31',
                'status' => 'Active',
            ],
        ];

        $tenants = [];
        foreach ($tenantsSeed as $idx => $tData) {
            $tenants[$idx] = Tenant::create($tData);
        }

        // 5. Rent Records & Rent Payments (6 months: Jul 2026 - Dec 2026)
        $rentSeed = [
            // December 2026
            ['t' => 1, 'cycle' => '2026-12', 'due' => '2026-12-05', 'status' => 'Paid', 'payDate' => '2026-12-02', 'method' => 'UPI', 'ref' => 'UPI-634812094'],
            ['t' => 3, 'cycle' => '2026-12', 'due' => '2026-12-05', 'status' => 'Paid', 'payDate' => '2026-12-01', 'method' => 'Bank Transfer', 'ref' => 'NEFT-90452187'],
            ['t' => 2, 'cycle' => '2026-12', 'due' => '2026-12-05', 'status' => 'Pending', 'payDate' => null, 'method' => null, 'ref' => null],
            ['t' => 4, 'cycle' => '2026-12', 'due' => '2026-12-05', 'status' => 'Pending', 'payDate' => null, 'method' => null, 'ref' => null],
            ['t' => 5, 'cycle' => '2026-12', 'due' => '2026-11-28', 'status' => 'Overdue', 'payDate' => null, 'method' => null, 'ref' => null],

            // November 2026
            ['t' => 1, 'cycle' => '2026-11', 'due' => '2026-11-05', 'status' => 'Paid', 'payDate' => '2026-11-04', 'method' => 'UPI', 'ref' => 'UPI-591023441'],
            ['t' => 2, 'cycle' => '2026-11', 'due' => '2026-11-05', 'status' => 'Paid', 'payDate' => '2026-11-05', 'method' => 'Cash', 'ref' => 'Receipt #1104'],
            ['t' => 3, 'cycle' => '2026-11', 'due' => '2026-11-05', 'status' => 'Paid', 'payDate' => '2026-11-02', 'method' => 'Bank Transfer', 'ref' => 'NEFT-88234011'],
            ['t' => 4, 'cycle' => '2026-11', 'due' => '2026-11-05', 'status' => 'Paid', 'payDate' => '2026-11-05', 'method' => 'UPI', 'ref' => 'UPI-591877203'],
            ['t' => 5, 'cycle' => '2026-11', 'due' => '2026-11-05', 'status' => 'Paid', 'payDate' => '2026-11-06', 'method' => 'Bank Transfer', 'ref' => 'IMPS-44291032'],

            // October 2026
            ['t' => 1, 'cycle' => '2026-10', 'due' => '2026-10-05', 'status' => 'Paid', 'payDate' => '2026-10-03', 'method' => 'UPI', 'ref' => 'UPI-552319044'],
            ['t' => 2, 'cycle' => '2026-10', 'due' => '2026-10-05', 'status' => 'Paid', 'payDate' => '2026-10-05', 'method' => 'UPI', 'ref' => 'UPI-552904112'],
            ['t' => 3, 'cycle' => '2026-10', 'due' => '2026-10-05', 'status' => 'Paid', 'payDate' => '2026-10-02', 'method' => 'Bank Transfer', 'ref' => 'NEFT-81209341'],
            ['t' => 4, 'cycle' => '2026-10', 'due' => '2026-10-05', 'status' => 'Paid', 'payDate' => '2026-10-04', 'method' => 'Cash', 'ref' => 'Receipt #1009'],
            ['t' => 5, 'cycle' => '2026-10', 'due' => '2026-10-05', 'status' => 'Paid', 'payDate' => '2026-10-05', 'method' => 'Bank Transfer', 'ref' => 'IMPS-39021145'],

            // September 2026
            ['t' => 1, 'cycle' => '2026-09', 'due' => '2026-09-05', 'status' => 'Paid', 'payDate' => '2026-09-04', 'method' => 'UPI', 'ref' => 'UPI-502184991'],
            ['t' => 2, 'cycle' => '2026-09', 'due' => '2026-09-05', 'status' => 'Paid', 'payDate' => '2026-09-05', 'method' => 'UPI', 'ref' => 'UPI-502840122'],
            ['t' => 3, 'cycle' => '2026-09', 'due' => '2026-09-05', 'status' => 'Paid', 'payDate' => '2026-09-02', 'method' => 'Bank Transfer', 'ref' => 'NEFT-77190234'],
            ['t' => 4, 'cycle' => '2026-09', 'due' => '2026-09-05', 'status' => 'Paid', 'payDate' => '2026-09-05', 'method' => 'UPI', 'ref' => 'UPI-503112090'],
            ['t' => 5, 'cycle' => '2026-09', 'due' => '2026-09-05', 'status' => 'Paid', 'payDate' => '2026-09-05', 'method' => 'Bank Transfer', 'ref' => 'IMPS-34019284'],

            // August 2026
            ['t' => 1, 'cycle' => '2026-08', 'due' => '2026-08-05', 'status' => 'Paid', 'payDate' => '2026-08-03', 'method' => 'UPI', 'ref' => 'UPI-462109381'],
            ['t' => 2, 'cycle' => '2026-08', 'due' => '2026-08-05', 'status' => 'Paid', 'payDate' => '2026-08-05', 'method' => 'Cash', 'ref' => 'Receipt #0804'],
            ['t' => 3, 'cycle' => '2026-08', 'due' => '2026-08-05', 'status' => 'Paid', 'payDate' => '2026-08-02', 'method' => 'Bank Transfer', 'ref' => 'NEFT-71029384'],
            ['t' => 4, 'cycle' => '2026-08', 'due' => '2026-08-05', 'status' => 'Paid', 'payDate' => '2026-08-01', 'method' => 'UPI', 'ref' => 'UPI-461098223'],
            ['t' => 5, 'cycle' => '2026-08', 'due' => '2026-08-05', 'status' => 'Paid', 'payDate' => '2026-08-05', 'method' => 'Bank Transfer', 'ref' => 'IMPS-29103847'],

            // July 2026
            ['t' => 1, 'cycle' => '2026-07', 'due' => '2026-07-05', 'status' => 'Paid', 'payDate' => '2026-07-04', 'method' => 'UPI', 'ref' => 'UPI-419023841'],
            ['t' => 2, 'cycle' => '2026-07', 'due' => '2026-07-05', 'status' => 'Paid', 'payDate' => '2026-07-05', 'method' => 'UPI', 'ref' => 'UPI-419883102'],
            ['t' => 3, 'cycle' => '2026-07', 'due' => '2026-07-05', 'status' => 'Paid', 'payDate' => '2026-07-02', 'method' => 'Bank Transfer', 'ref' => 'NEFT-65019283'],
            ['t' => 5, 'cycle' => '2026-07', 'due' => '2026-07-05', 'status' => 'Paid', 'payDate' => '2026-07-05', 'method' => 'Bank Transfer', 'ref' => 'IMPS-24109283'],
        ];

        foreach ($rentSeed as $row) {
            $tenant = $tenants[$row['t']];
            $record = RentRecord::create([
                'tenant_id' => $tenant->id,
                'property_id' => $tenant->property_id,
                'billing_cycle' => $row['cycle'],
                'due_date' => $row['due'],
                'amount_due' => $tenant->monthly_rent,
                'status' => $row['status'],
            ]);

            if ($row['status'] === 'Paid') {
                RentPayment::create([
                    'rent_record_id' => $record->id,
                    'amount' => $tenant->monthly_rent,
                    'payment_date' => $row['payDate'],
                    'payment_method' => $row['method'],
                    'reference' => $row['ref'],
                ]);
            }
        }

        // 6. Sample Booking Requests
        BookingRequest::create([
            'reference_no' => 'RN-2026-4812',
            'user_id' => $customer->id,
            'property_id' => $properties[2]->id,
            'customer_name' => $customer->name,
            'email' => $customer->email,
            'mobile' => $customer->mobile,
            'move_in_date' => '2026-12-15',
            'rental_duration' => '11 Months',
            'message' => 'Family of 3 looking to move in mid-December. Would love to schedule a visit this weekend.',
            'status' => 'Pending',
        ]);

        BookingRequest::create([
            'reference_no' => 'RN-2026-4759',
            'user_id' => $customer2->id,
            'property_id' => $properties[7]->id,
            'customer_name' => $customer2->name,
            'email' => $customer2->email,
            'mobile' => $customer2->mobile,
            'move_in_date' => '2027-01-01',
            'rental_duration' => '12 Months (1 Year)',
            'message' => 'Relocating to Coimbatore for work. Non-smokers, no pets.',
            'status' => 'Pending',
        ]);
    }
}
