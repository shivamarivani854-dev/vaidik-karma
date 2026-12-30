<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Category;
use App\Models\City;
use App\Models\Festival;
use App\Models\KitTemplate;
use App\Models\Product;
use App\Models\Puja;
use App\Models\SlotTemplate;
use App\Models\StockLevel;
use App\Models\Warehouse;
use App\Models\Zone;
use Illuminate\Database\Seeder;

/**
 * Sample catalog for Lucknow. Prices, HSN codes and GST rates are placeholders:
 * replace them with your own, and have a CA confirm the tax columns, before selling.
 */
class CatalogSeeder extends Seeder
{
    private array $v = [];

    public function run(): void
    {
        $lucknow = City::create(['name_en' => 'Lucknow', 'name_hi' => 'लखनऊ']);
        // Rough boxes around each area. Redraw them in admin before launch.
        $zone = fn ($en, $hi, $pins, $s, $w, $n, $e, $fee) => Zone::create(['city_id' => $lucknow->id, 'name_en' => $en, 'name_hi' => $hi, 'pincodes' => $pins, 'delivery_fee_paise' => $fee, 'polygon' => [[$s, $w], [$s, $e], [$n, $e], [$n, $w]]]);
        $zone('Gomti Nagar', 'गोमती नगर', ['226010', '226028'], 26.835, 80.975, 26.880, 81.040, 4000);
        $zone('Aliganj', 'अलीगंज', ['226024', '226020'], 26.880, 80.925, 26.915, 80.975, 4000);
        $zone('Hazratganj', 'हज़रतगंज', ['226001', '226018'], 26.835, 80.925, 26.865, 80.975, 3000);
        $zone('Indira Nagar', 'इंदिरा नगर', ['226016'], 26.880, 80.975, 26.910, 81.020, 4000);
        $zone('Alambagh', 'आलमबाग', ['226005', '226012'], 26.785, 80.880, 26.835, 80.925, 5000);

        $wh = Warehouse::create(['city_id' => $lucknow->id, 'name' => 'Lucknow dark store', 'address' => 'Address to be added']);
        for ($h = 6; $h < 20; $h += 2) {
            SlotTemplate::create(['starts_at' => sprintf('%02d:00', $h), 'ends_at' => sprintf('%02d:00', $h + 2), 'capacity' => 12]);
        }

        // slug => [en, hi, art, discount bp or null for the general rule, points bp or null]
        $cats = [];
        foreach ([
            'essentials' => ['Puja essentials', 'पूजा की ज़रूरी सामग्री', 'kumkum', null, null], 'dhoop' => ['Dhoop and agarbatti', 'धूप और अगरबत्ती', 'agarbatti', null, null],
            'flowers' => ['Flowers and leaves', 'फूल और पत्ते', 'flowers', null, null], 'fruit' => ['Fruit and prasad', 'फल और प्रसाद', 'fruit', 500, 200],
            'ghee' => ['Ghee, honey and dry fruit', 'घी, शहद और मेवा', 'ghee', 0, 100], 'vessels' => ['Kalash and vessels', 'कलश और बर्तन', 'kalash', null, null],
            'cloth' => ['Cloth and vastra', 'वस्त्र', 'cloth', null, null], 'havan' => ['Havan samagri', 'हवन सामग्री', 'havan', null, null], 'books' => ['Books and idols', 'पुस्तक और मूर्ति', 'book', null, null],
        ] as $slug => [$en, $hi, $art, $d, $p]) {
            $cats[$slug] = Category::create(['slug' => $slug, 'name_en' => $en, 'name_hi' => $hi, 'art' => $art, 'discount_rate_bp' => $d, 'points_rate_bp' => $p, 'sort' => count($cats)]);
        }

        // key, category, art, en, hi, spellings, gst bp, hsn, flags (P perishable, F food), variants [en, hi, MRP ₹, price ₹]
        $rows = [
            ['roli', 'essentials', 'kumkum', 'Roli kumkum', 'रोली कुमकुम', 'rolee roli kumkum kumkuma sindoor tika', 0, '3307', '', [['50 g', '50 ग्राम', 30, 25], ['100 g', '100 ग्राम', 55, 45]]],
            ['haldi', 'essentials', 'turmeric', 'Haldi powder', 'हल्दी पाउडर', 'haldee haldi turmeric', 500, '0910', 'F', [['100 g', '100 ग्राम', 40, 34]]],
            ['haldigath', 'essentials', 'turmeric', 'Whole haldi', 'हल्दी की गांठ', 'haldi ganth gaanth sabut', 500, '0910', 'F', [['5 pieces', '5 नग', 25, 20]]],
            ['chandan', 'essentials', 'sandal', 'Chandan powder', 'चंदन पाउडर', 'chandan sandal sandalwood', 500, '1211', '', [['25 g', '25 ग्राम', 80, 65], ['50 g', '50 ग्राम', 150, 125]]],
            ['mauli', 'essentials', 'thread', 'Kalawa (mauli)', 'कलावा (मौली)', 'kalava kalawa mauli moli raksha sutra', 0, '5204', '', [['1 roll', '1 गोला', 20, 15], ['5 rolls', '5 गोले', 95, 70]]],
            ['akshat', 'essentials', 'rice', 'Akshat (whole rice)', 'अक्षत (साबुत चावल)', 'akshat chawal rice chaawal', 500, '1006', 'F', [['250 g (1 pav)', '250 ग्राम (1 पाव)', 35, 30], ['500 g', '500 ग्राम', 65, 55], ['1.25 kg (sava kilo)', 'सवा किलो', 150, 130]]],
            ['supari', 'essentials', 'supari', 'Puja supari', 'पूजा सुपारी', 'supari betel nut kasaili', 500, '0802', '', [['5 pieces', '5 नग', 25, 20], ['11 pieces', '11 नग', 50, 40]]],
            ['laung', 'essentials', 'spice', 'Laung and elaichi', 'लौंग और इलायची', 'long laung clove elaichi ilaichi cardamom', 500, '0907', 'F', [['20 g', '20 ग्राम', 70, 60]]],
            ['kapoor', 'essentials', 'camphor', 'Kapoor (camphor)', 'कपूर', 'kapur kapoor camphor bhimseni', 500, '2914', '', [['50 g', '50 ग्राम', 90, 75], ['100 g', '100 ग्राम', 170, 145]]],
            ['batti', 'essentials', 'diya', 'Cotton wicks', 'रुई की बत्ती', 'rui batti ruee cotton wick', 0, '5601', '', [['100 round', '100 गोल', 30, 25], ['50 long', '50 लंबी', 30, 25]]],
            ['janeu', 'essentials', 'thread', 'Janeu', 'जनेऊ', 'janeu yagyopavit janevu', 0, '5204', '', [['2 pieces', '2 नग', 20, 15], ['5 pieces', '5 नग', 45, 35]]],
            ['gangajal', 'essentials', 'water', 'Gangajal', 'गंगाजल', 'ganga jal gangajal', 0, '2201', '', [['200 ml', '200 मिली', 40, 35], ['500 ml', '500 मिली', 80, 70]]],
            ['itra', 'essentials', 'water', 'Itra', 'इत्र', 'attar itr itra perfume', 1800, '3303', '', [['3 ml', '3 मिली', 60, 50]]],
            ['sindoor', 'essentials', 'kumkum', 'Sindoor', 'सिंदूर', 'sindur sindoor', 0, '3304', '', [['25 g', '25 ग्राम', 35, 30]]],
            ['abir', 'essentials', 'kumkum', 'Abir and gulal', 'अबीर और गुलाल', 'abeer abir gulal', 500, '3204', '', [['100 g', '100 ग्राम', 40, 32]]],
            ['agarbatti', 'dhoop', 'agarbatti', 'Agarbatti, mogra', 'अगरबत्ती, मोगरा', 'agarbati agarbatti incense mogra', 500, '3307', '', [['20 sticks', '20 तीलियाँ', 25, 20], ['100 sticks', '100 तीलियाँ', 110, 90]]],
            ['dhoop', 'dhoop', 'agarbatti', 'Guggal dhoop', 'गुग्गल धूप', 'dhup dhoop guggal gugal', 500, '3307', '', [['12 sticks', '12 नग', 60, 50], ['50 g loose', '50 ग्राम खुली', 80, 68]]],
            ['loban', 'dhoop', 'havan', 'Loban', 'लोबान', 'lobaan loban benzoin', 500, '1301', '', [['50 g', '50 ग्राम', 90, 75]]],
            ['genda', 'flowers', 'flowers', 'Marigold flowers', 'गेंदे के फूल', 'genda gende phool marigold flower', 0, '0603', 'P', [['250 g (1 pav)', '250 ग्राम (1 पाव)', 50, 45], ['500 g', '500 ग्राम', 90, 80]]],
            ['mala', 'flowers', 'flowers', 'Marigold garland', 'गेंदे की माला', 'mala haar garland genda', 0, '0603', 'P', [['1 garland', '1 माला', 30, 25], ['5 garlands', '5 माला', 140, 115]]],
            ['gulab', 'flowers', 'flowers', 'Rose petals', 'गुलाब की पंखुड़ी', 'gulab rose petals', 0, '0603', 'P', [['100 g', '100 ग्राम', 60, 50]]],
            ['aampatta', 'flowers', 'leaf', 'Mango leaves', 'आम के पत्ते', 'aam patta pallav mango leaves', 0, '0604', 'P', [['11 leaves', '11 पत्ते', 20, 15], ['Toran, 5 ft', 'तोरण, 5 फीट', 90, 75]]],
            ['paan', 'flowers', 'leaf', 'Betel leaves', 'पान के पत्ते', 'paan pan patta betel leaf', 0, '1404', 'P', [['5 leaves', '5 पत्ते', 20, 15], ['11 leaves', '11 पत्ते', 40, 32]]],
            ['tulsi', 'flowers', 'leaf', 'Tulsi leaves', 'तुलसी दल', 'tulsi tulasi basil', 0, '0604', 'P', [['1 bunch', '1 गुच्छा', 15, 12]]],
            ['belpatra', 'flowers', 'leaf', 'Bel patra', 'बेल पत्र', 'belpatra bel patra bilva', 0, '0604', 'P', [['21 leaves', '21 पत्ते', 30, 25], ['108 leaves', '108 पत्ते', 120, 100]]],
            ['durva', 'flowers', 'leaf', 'Durva grass', 'दूर्वा', 'doob durva dub grass', 0, '0604', 'P', [['1 bunch', '1 गुच्छा', 15, 12]]],
            ['kela_patta', 'flowers', 'leaf', 'Banana leaf stems', 'केले के खंभे', 'kela patta khamba banana leaf', 0, '0604', 'P', [['2 stems', '2 खंभे', 120, 100]]],
            ['nariyal', 'fruit', 'coconut', 'Coconut with husk', 'जटा वाला नारियल', 'nariyal narial coconut jata', 0, '0801', 'F', [['1 piece', '1 नग', 45, 38], ['2 pieces', '2 नग', 90, 74]]],
            ['gola', 'fruit', 'coconut', 'Dry coconut (gola)', 'सूखा गोला', 'gola gari dry coconut khopra', 500, '0801', 'F', [['1 piece', '1 नग', 60, 52]]],
            ['fal', 'fruit', 'fruit', 'Five seasonal fruits', 'पंच फल', 'fal phal fruit panch phal', 0, '0810', 'PF', [['About 1 kg', 'लगभग 1 किलो', 160, 145]]],
            ['kela', 'fruit', 'banana', 'Bananas', 'केले', 'kela kele banana', 0, '0803', 'PF', [['6 pieces', '6 नग', 45, 40], ['12 pieces', '12 नग', 85, 75]]],
            ['batasha', 'fruit', 'sweets', 'Batasha', 'बताशे', 'batasha batashe', 500, '1704', 'F', [['250 g (1 pav)', '250 ग्राम (1 पाव)', 45, 38]]],
            ['mishri', 'fruit', 'sweets', 'Mishri', 'मिश्री', 'misri mishri sugar candy', 500, '1701', 'F', [['200 g', '200 ग्राम', 50, 42]]],
            ['pede', 'fruit', 'sweets', 'Fresh peda', 'ताज़े पेड़े', 'peda pede mithai prasad sweets', 500, '1704', 'PF', [['250 g', '250 ग्राम', 140, 130], ['500 g', '500 ग्राम', 270, 250]]],
            ['doodh', 'fruit', 'milk', 'Milk and curd set', 'दूध और दही', 'doodh dahi milk curd', 500, '0401', 'PF', [['500 ml + 200 g', '500 मिली + 200 ग्राम', 65, 62]]],
            ['ghee', 'ghee', 'ghee', 'Desi cow ghee', 'देसी गाय का घी', 'desi ghee ghi gai cow', 500, '0405', 'F', [['200 g', '200 ग्राम', 190, 178], ['500 g', '500 ग्राम', 440, 415], ['1 kg', '1 किलो', 860, 810]]],
            ['shahad', 'ghee', 'honey', 'Honey', 'शहद', 'shahad madhu honey', 500, '0409', 'F', [['50 g', '50 ग्राम', 45, 40], ['250 g', '250 ग्राम', 160, 145]]],
            ['mewa', 'ghee', 'dryfruit', 'Panchmewa', 'पंचमेवा', 'panchmewa panch meva mewa dry fruit', 500, '0813', 'F', [['100 g', '100 ग्राम', 160, 148], ['250 g', '250 ग्राम', 380, 350]]],
            ['makhana', 'ghee', 'dryfruit', 'Makhana', 'मखाना', 'makhana makhane fox nut', 500, '2008', 'F', [['100 g', '100 ग्राम', 150, 138]]],
            ['kalash', 'vessels', 'kalash', 'Puja kalash', 'पूजा कलश', 'kalash kalas lota copper brass', 500, '7418', '', [['Clay', 'मिट्टी', 60, 50], ['Copper', 'तांबा', 420, 360], ['Brass', 'पीतल', 560, 490]]],
            ['diya', 'vessels', 'diya', 'Clay diya', 'मिट्टी के दीये', 'diya deepak diye deep', 0, '6912', '', [['11 pieces', '11 नग', 45, 38], ['21 pieces', '21 नग', 80, 68]]],
            ['deepak', 'vessels', 'diya', 'Brass deepak', 'पीतल का दीपक', 'deepak diya brass pital', 500, '7418', '', [['Small', 'छोटा', 150, 125], ['Large', 'बड़ा', 320, 275]]],
            ['thali', 'vessels', 'thali', 'Puja thali set', 'पूजा थाली सेट', 'thali thaali plate set', 1200, '7323', '', [['Steel', 'स्टील', 380, 320], ['Brass', 'पीतल', 890, 760]]],
            ['ghanti', 'vessels', 'bell', 'Brass bell', 'पीतल की घंटी', 'ghanti ghanta bell', 500, '8306', '', [['Medium', 'मध्यम', 240, 199]]],
            ['shankh', 'vessels', 'conch', 'Shankh', 'शंख', 'shankh sankh conch', 500, '0508', '', [['For puja', 'पूजा के लिए', 350, 299], ['For blowing', 'बजाने वाला', 650, 560]]],
            ['pattal', 'vessels', 'leaf', 'Leaf plates and bowls', 'पत्तल और दोने', 'pattal dona done leaf plates', 0, '4602', '', [['25 + 25 pieces', '25 + 25 नग', 150, 125]]],
            ['lalkapda', 'cloth', 'cloth', 'Red cloth', 'लाल कपड़ा', 'lal kapda red cloth', 500, '5208', '', [['1.25 m (sava meter)', 'सवा मीटर', 80, 65]]],
            ['pilakapda', 'cloth', 'cloth_yellow', 'Yellow cloth', 'पीला कपड़ा', 'peela pila kapda yellow cloth pitambar', 500, '5208', '', [['1.25 m (sava meter)', 'सवा मीटर', 80, 65]]],
            ['chunri', 'cloth', 'cloth', 'Mata ki chunri', 'माता की चुनरी', 'chunri chunari mata', 500, '6214', '', [['Medium', 'मध्यम', 120, 95], ['Large', 'बड़ी', 260, 215]]],
            ['dhoti', 'cloth', 'cloth_white', 'Dhoti and gamcha', 'धोती और गमछा', 'dhoti gamcha angvastra', 500, '5208', '', [['1 set', '1 सेट', 420, 360]]],
            ['havansamagri', 'havan', 'havan', 'Havan samagri mix', 'हवन सामग्री', 'hawan havan samagri mix', 500, '3307', '', [['500 g', '500 ग्राम', 110, 92], ['1 kg', '1 किलो', 210, 175]]],
            ['samidha', 'havan', 'wood', 'Mango wood samidha', 'आम की समिधा', 'samidha aam lakdi lakri wood', 0, '4401', '', [['2 kg', '2 किलो', 120, 100], ['5 kg', '5 किलो', 280, 240]]],
            ['til', 'havan', 'sesame', 'Black sesame', 'काले तिल', 'til kale til sesame', 500, '1207', 'F', [['100 g', '100 ग्राम', 40, 34], ['250 g', '250 ग्राम', 90, 78]]],
            ['jau', 'havan', 'sesame', 'Barley (jau)', 'जौ', 'jau jav barley', 0, '1003', 'F', [['250 g', '250 ग्राम', 30, 25]]],
            ['kund', 'havan', 'havan', 'Havan kund', 'हवन कुंड', 'hawan kund havan', 1200, '7323', '', [['9 inch, iron', '9 इंच, लोहा', 480, 410], ['12 inch, iron', '12 इंच, लोहा', 780, 670]]],
            ['kusha', 'havan', 'darbha', 'Kusha grass', 'कुशा', 'kush kusha darbha', 0, '1404', '', [['1 bundle', '1 गट्ठी', 40, 32]]],
            ['uple', 'havan', 'wood', 'Cow dung cakes', 'गोबर के उपले', 'uple kande gobar cow dung', 0, '3101', '', [['12 pieces', '12 नग', 80, 65]]],
            ['jauaata', 'havan', 'rice', 'Barley flour', 'जौ का आटा', 'jau ka aata barley flour', 500, '1102', 'F', [['500 g', '500 ग्राम', 60, 50]]],
            ['katha', 'books', 'book', 'Satyanarayan Katha book', 'सत्यनारायण कथा पुस्तक', 'satyanarayan katha book pustak', 0, '4901', '', [['Hindi', 'हिंदी', 40, 35]]],
            ['ganesh', 'books', 'idol', 'Clay Ganesh murti', 'मिट्टी के गणेश जी', 'ganesh ganpati murti idol', 0, '6913', '', [['6 inch', '6 इंच', 350, 299], ['9 inch', '9 इंच', 650, 560]]],
            ['lakshmi', 'books', 'idol', 'Lakshmi Ganesh pair', 'लक्ष्मी गणेश जोड़ी', 'laxmi lakshmi ganesh murti', 0, '6913', '', [['Clay, 6 inch', 'मिट्टी, 6 इंच', 420, 360]]],
        ];
        foreach ($rows as [$key, $cat, $art, $en, $hi, $syn, $gst, $hsn, $flags, $variants]) {
            $perish = str_contains($flags, 'P');
            $p = Product::create([
                'category_id' => $cats[$cat]->id, 'art' => $art, 'name_en' => $en, 'name_hi' => $hi, 'synonyms' => explode(' ', $syn), 'gst_rate_bp' => $gst, 'hsn_code' => $hsn,
                'is_perishable' => $perish, 'is_food' => str_contains($flags, 'F'), 'manufacturer' => $perish ? 'Bought fresh each morning' : 'Supplier name to be added',
                'shelf_life_days' => $perish ? 1 : null,
                'description_en' => $perish ? 'Bought fresh on the morning of delivery.' : 'Checked and packed at our Lucknow store.',
                'description_hi' => $perish ? 'डिलीवरी की सुबह ताज़ा खरीदा जाता है।' : 'हमारे लखनऊ स्टोर पर जाँचकर पैक किया जाता है।',
            ]);
            foreach ($variants as $n => [$len, $lhi, $mrp, $price]) {
                $v = $p->variants()->create(['sku' => strtoupper($key).'-'.($n + 1), 'label_en' => $len, 'label_hi' => $lhi, 'mrp_paise' => $mrp * 100, 'price_paise' => $price * 100]);
                StockLevel::create(['warehouse_id' => $wh->id, 'variant_id' => $v->id, 'on_hand' => $perish ? 0 : 60, 'availability_mode' => $perish ? 'daily' : 'stocked']);
                $this->v[$key.':'.$n] = $v->id;
            }
        }

        $base = 'roli:0 haldi:0 chandan:0 mauli:0 akshat:0 supari:0 laung:0 kapoor:0 batti:0 agarbatti:0 dhoop:0 gangajal:0';
        $havan = 'havansamagri:1 samidha:0 ghee:1 til:0 jau:0 gola:0';
        foreach ([
            ['satyanarayan-katha', 'Satyanarayan Katha', 'सत्यनारायण कथा', 'book', 'For a new beginning, a full moon or giving thanks.', 'नए काम, पूर्णिमा या धन्यवाद के लिए।', "$base kalash:0 nariyal:0 aampatta:0 paan:0 tulsi:0 genda:0 mala:0 kela_patta:0 fal:0 kela:1 doodh:0 shahad:0 mewa:0 pilakapda:0 janeu:0 katha:0*", false],
            ['griha-pravesh', 'Griha Pravesh', 'गृह प्रवेश', 'kalash', 'For the first day in a new home.', 'नए घर के पहले दिन के लिए।', "$base $havan kalash:1 nariyal:1 aampatta:1 paan:1 genda:1 mala:1 fal:0 mewa:0 lalkapda:0 pilakapda:0 diya:0 ganesh:0* kund:0*", false],
            ['ganesh-puja', 'Ganesh Puja', 'गणेश पूजा', 'idol', 'Before any new work.', 'हर नए काम से पहले।', "$base sindoor:0 durva:0 genda:0 mala:0 nariyal:0 paan:0 pede:0 janeu:0 lalkapda:0 ganesh:0*", false],
            ['lakshmi-puja', 'Lakshmi Puja', 'लक्ष्मी पूजा', 'diya', 'For Diwali, Dhanteras or a new shop.', 'दीपावली, धनतेरस या नई दुकान के लिए।', "$base diya:1 genda:1 mala:1 batasha:0 mishri:0 nariyal:0 paan:0 lalkapda:0 fal:0 itra:0 lakshmi:0*", false],
            ['rudrabhishek', 'Rudrabhishek', 'रुद्राभिषेक', 'water', 'For Shiva, most often in Sawan or on Mondays.', 'भगवान शिव के लिए, सावन या सोमवार को।', "$base belpatra:1 doodh:0 shahad:1 ghee:0 gangajal:1 genda:0 gulab:0 fal:0 janeu:0 itra:0 dhoti:0*", false],
            ['navratri-puja', 'Navratri Puja', 'नवरात्रि पूजा', 'flowers', 'Kalash sthapana and nine days of worship.', 'कलश स्थापना और नौ दिन की पूजा।', "$base kalash:0 nariyal:0 chunri:0 aampatta:0 jau:0 genda:0 mala:0 sindoor:0 mewa:0 lalkapda:0 fal:0", false],
            ['vastu-shanti', 'Vastu Shanti', 'वास्तु शांति', 'havan', 'With havan, for a home or an office.', 'हवन के साथ, घर या दफ़्तर के लिए।', "$base $havan kalash:0 nariyal:1 aampatta:1 paan:1 genda:0 mala:0 fal:0 kund:0* lalkapda:0 pilakapda:0", false],
            ['mundan', 'Mundan', 'मुंडन संस्कार', 'thread', "A child's first haircut.", 'बच्चे का पहला मुंडन।', "$base kalash:0 nariyal:0 genda:0 mala:0 doodh:0 pilakapda:0 pede:0 fal:0", false],
            ['namkaran', 'Namkaran', 'नामकरण', 'bell', 'The naming ceremony.', 'नाम रखने का संस्कार।', "$base $havan kalash:0 nariyal:0 genda:0 mala:0 pilakapda:0 pede:1 fal:0", false],
            ['vivah', 'Vivah', 'विवाह', 'cloth', 'Samagri for the wedding mandap and phere.', 'विवाह मंडप और फेरों की सामग्री।', "$base $havan kalash:1 haldi:0 haldigath:0 sindoor:0 nariyal:1 aampatta:1 paan:1 supari:1 genda:1 mala:1 gulab:0 kela_patta:0 lalkapda:0 pilakapda:0 mewa:1 kund:1* dhoti:0*", false],
            ['sundarkand', 'Sundarkand Path', 'सुंदरकांड पाठ', 'bell', 'For Hanuman ji, on a Tuesday or Saturday.', 'हनुमान जी के लिए, मंगलवार या शनिवार को।', "$base sindoor:0 mala:0 genda:0 batasha:0 kela:0 nariyal:0 lalkapda:0 tulsi:0", false],
            ['shradh', 'Shradh and Tarpan', 'श्राद्ध और तर्पण', 'sesame', 'Samagri for the rites of ancestors.', 'पितरों के कर्म की सामग्री।', 'til:1 jau:0 kusha:0 jauaata:0 akshat:0 gangajal:0 doodh:0 shahad:0 ghee:0 chandan:0 janeu:0 supari:0 paan:0 tulsi:0 pattal:0 dhoti:0*', true],
        ] as $n => [$slug, $en, $hi, $art, $den, $dhi, $items, $solemn]) {
            $puja = Puja::create(['slug' => $slug, 'name_en' => $en, 'name_hi' => $hi, 'art' => $art, 'description_en' => $den, 'description_hi' => $dhi, 'is_solemn' => $solemn, 'sort' => $n]);
            $kit = KitTemplate::create(['puja_id' => $puja->id, 'name_en' => "$en kit", 'name_hi' => "$hi किट", 'is_default' => true]);
            $seen = [];
            foreach (explode(' ', $items) as $s => $code) {
                $opt = str_ends_with($code, '*');
                $code = rtrim($code, '*');
                $product = strstr($code, ':', true);
                if (isset($seen[$product])) {
                    $seen[$product]->update(['variant_id' => $this->v[$code]]);

                    continue;
                }
                $seen[$product] = $kit->items()->create(['variant_id' => $this->v[$code], 'default_qty' => 1, 'is_optional' => $opt, 'sort' => $s]);
            }
        }

        Banner::create(['title_en' => 'Got a list from Pandit ji?', 'title_hi' => 'पंडित जी ने सूची दी है?', 'body_en' => 'Send a photo. We price it and bring everything home.', 'body_hi' => 'फोटो भेजें। हम दाम बताएंगे और सब घर पहुँचाएंगे।', 'art' => 'list', 'target' => '/upload/new', 'sort' => 0]);
        // Dates to be checked against a panchang before each season.
        foreach ([['Makar Sankranti', 'मकर संक्रांति', '2027-01-15', null], ['Basant Panchami', 'बसंत पंचमी', '2027-02-11', null], ['Maha Shivratri', 'महाशिवरात्रि', '2027-03-06', 'rudrabhishek'], ['Holi', 'होली', '2027-03-22', null], ['Chaitra Navratri begins', 'चैत्र नवरात्रि आरंभ', '2027-04-07', 'navratri-puja']] as [$en, $hi, $date, $puja]) {
            Festival::create(['name_en' => $en, 'name_hi' => $hi, 'date' => $date, 'puja_id' => $puja ? Puja::where('slug', $puja)->value('id') : null]);
        }
    }
}
