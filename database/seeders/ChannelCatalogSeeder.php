<?php

namespace Database\Seeders;

use App\Models\ChannelCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ChannelCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $channels = [
            // MARKETPLACE
            ['Shopee', 'shopee', 'marketplace', 'https://shopee.co.id', ['shopee mall', 'shopee seller', 'shopee indonesia'], ['ID', 'MY', 'SG', 'TH', 'VN', 'PH', 'TW', 'BR'], 'regional', 1],
            ['Tokopedia', 'tokopedia', 'marketplace', 'https://www.tokopedia.com', ['tokopedia seller', 'toped'], ['ID'], 'country_specific', 2],
            ['Lazada', 'lazada', 'marketplace', 'https://www.lazada.com', ['lazada seller'], ['ID', 'MY', 'SG', 'TH', 'VN', 'PH'], 'regional', 3],
            ['Amazon', 'amazon', 'marketplace', 'https://www.amazon.com', ['amazon marketplace', 'amazon seller central', 'amzn'], [], 'global', 4],
            ['eBay', 'ebay', 'marketplace', 'https://www.ebay.com', ['ebay seller'], [], 'global', 5],
            ['Walmart Marketplace', 'walmart-marketplace', 'marketplace', 'https://marketplace.walmart.com', ['walmart seller'], ['US'], 'country_specific', 6],
            ['AliExpress', 'aliexpress', 'marketplace', 'https://www.aliexpress.com', ['ali express'], [], 'global', 7],
            ['Alibaba.com', 'alibaba', 'marketplace', 'https://www.alibaba.com', ['alibaba wholesale'], [], 'global', 8],
            ['Etsy', 'etsy', 'marketplace', 'https://www.etsy.com', ['etsy shop'], [], 'global', 9],
            ['Temu', 'temu', 'marketplace', 'https://www.temu.com', ['temu seller'], [], 'unverified', 10],
            ['Mercado Libre', 'mercado-libre', 'marketplace', 'https://www.mercadolibre.com', ['mercadolibre', 'meli'], [], 'unverified', 11],
            ['Rakuten', 'rakuten', 'marketplace', 'https://www.rakuten.com', ['rakuten marketplace'], [], 'unverified', 12],
            ['Flipkart', 'flipkart', 'marketplace', 'https://www.flipkart.com', ['flipkart seller'], ['IN'], 'country_specific', 13],
            ['Coupang', 'coupang', 'marketplace', 'https://www.coupang.com', ['coupang seller'], ['KR'], 'country_specific', 14],
            ['JD.com', 'jd-com', 'marketplace', 'https://www.jd.com', ['jingdong'], ['CN'], 'country_specific', 15],
            ['Taobao', 'taobao', 'marketplace', 'https://www.taobao.com', ['taobao seller'], ['CN'], 'country_specific', 16],
            ['Tmall', 'tmall', 'marketplace', 'https://www.tmall.com', ['t mall'], ['CN'], 'country_specific', 17],
            ['Pinduoduo', 'pinduoduo', 'marketplace', 'https://www.pinduoduo.com', ['pdd'], ['CN'], 'country_specific', 18],
            ['SHEIN Marketplace', 'shein', 'marketplace', 'https://www.shein.com', ['shein seller'], [], 'unverified', 19],
            ['Zalando', 'zalando', 'marketplace', 'https://www.zalando.com', ['zalando partner'], [], 'unverified', 20],
            ['Vinted', 'vinted', 'marketplace', 'https://www.vinted.com', ['vinted seller'], [], 'unverified', 21],
            ['Wildberries', 'wildberries', 'marketplace', 'https://www.wildberries.ru', ['wb marketplace'], [], 'unverified', 22],
            ['Ozon', 'ozon', 'marketplace', 'https://www.ozon.ru', ['ozon seller'], [], 'unverified', 23],
            ['Jumia', 'jumia', 'marketplace', 'https://www.jumia.com', ['jumia seller'], [], 'unverified', 24],
            ['Takealot', 'takealot', 'marketplace', 'https://www.takealot.com', ['takealot seller'], ['ZA'], 'country_specific', 25],
            ['Allegro', 'allegro', 'marketplace', 'https://allegro.pl', ['allegro seller'], ['PL'], 'country_specific', 26],
            ['Carousell', 'carousell', 'marketplace', 'https://www.carousell.com', ['carousell seller'], ['SG', 'MY', 'PH', 'HK', 'TW'], 'regional', 27],
            ['OLX', 'olx', 'marketplace', 'https://www.olx.com', ['olx seller'], [], 'unverified', 28],
            ['Blibli', 'blibli', 'marketplace', 'https://www.blibli.com', ['blibli seller'], ['ID'], 'country_specific', 29],
            ['Bukalapak', 'bukalapak', 'marketplace', 'https://www.bukalapak.com', ['buka lapak'], ['ID'], 'country_specific', 30],
            ['Qoo10', 'qoo10', 'marketplace', 'https://www.qoo10.com', ['qoo ten'], ['SG', 'JP'], 'regional', 31],

            // FOOD DELIVERY
            ['TikTok Shop', 'tiktok-shop', 'social_commerce', 'https://seller.tiktok.com', ['tiktok commerce'], [], 'unverified', 32],
            ['GoFood', 'gofood', 'food_delivery', 'https://www.gojek.com/gofood', ['gofood merchant', 'gojek food'], ['ID'], 'country_specific', 33],
            ['GrabFood', 'grabfood', 'food_delivery', 'https://www.grab.com/food/', ['grab food merchant'], ['ID', 'MY', 'SG', 'TH', 'VN', 'PH'], 'regional', 34],
            ['ShopeeFood', 'shopeefood', 'food_delivery', 'https://shopeefood.co.id', ['shopee food'], ['ID', 'MY', 'TH', 'VN'], 'regional', 35],
            ['Uber Eats', 'uber-eats', 'food_delivery', 'https://www.ubereats.com', ['ubereats'], [], 'unverified', 36],
            ['DoorDash', 'doordash', 'food_delivery', 'https://www.doordash.com', ['doordash merchant'], [], 'unverified', 37],
            ['foodpanda', 'foodpanda', 'food_delivery', 'https://www.foodpanda.com', ['food panda merchant'], [], 'unverified', 38],
            ['Deliveroo', 'deliveroo', 'food_delivery', 'https://deliveroo.com', ['deliveroo merchant'], [], 'unverified', 39],
            ['Just Eat', 'just-eat', 'food_delivery', 'https://www.just-eat.com', ['justeat'], [], 'unverified', 40],
            ['iFood', 'ifood', 'food_delivery', 'https://www.ifood.com.br', ['ifood merchant'], ['BR'], 'country_specific', 41],
            ['Rappi', 'rappi', 'food_delivery', 'https://www.rappi.com', ['rappi merchant'], [], 'unverified', 42],
            ['PedidosYa', 'pedidosya', 'food_delivery', 'https://www.pedidosya.com', ['pedidos ya'], [], 'unverified', 43],
            ['Swiggy', 'swiggy', 'food_delivery', 'https://www.swiggy.com', ['swiggy partner'], ['IN'], 'country_specific', 44],
            ['Zomato', 'zomato', 'food_delivery', 'https://www.zomato.com', ['zomato merchant'], [], 'unverified', 45],
            ['Meituan', 'meituan', 'food_delivery', 'https://www.meituan.com', ['meituan waimai'], ['CN'], 'country_specific', 46],
            ['Ele.me', 'ele-me', 'food_delivery', 'https://www.ele.me', ['eleme'], ['CN'], 'country_specific', 47],
            ['Wolt', 'wolt', 'food_delivery', 'https://wolt.com', ['wolt merchant'], [], 'unverified', 48],
            ['Glovo', 'glovo', 'food_delivery', 'https://glovoapp.com', ['glovo partner'], [], 'unverified', 49],
            ['Talabat', 'talabat', 'food_delivery', 'https://www.talabat.com', ['talabat merchant'], [], 'unverified', 50],
            ['HungerStation', 'hungerstation', 'food_delivery', 'https://hungerstation.com', ['hunger station'], ['SA'], 'country_specific', 51],
            ['Keeta', 'keeta', 'food_delivery', 'https://www.keeta.com', ['keeta merchant'], [], 'unverified', 52],
            ['Grubhub', 'grubhub', 'food_delivery', 'https://www.grubhub.com', ['grubhub merchant'], ['US'], 'country_specific', 53],

            // GROCERY / QUICK COMMERCE
            ['Instacart', 'instacart', 'grocery', 'https://www.instacart.com', ['instacart retailer'], ['US', 'CA'], 'regional', 54],
            ['Amazon Fresh', 'amazon-fresh', 'grocery', 'https://www.amazon.com/amazonfresh', ['amazon grocery'], [], 'unverified', 55],
            ['GrabMart', 'grabmart', 'grocery', 'https://www.grab.com/mart/', ['grab mart'], ['ID', 'MY', 'SG', 'TH', 'VN', 'PH'], 'regional', 56],
            ['Blinkit', 'blinkit', 'grocery', 'https://blinkit.com', ['grofers'], ['IN'], 'country_specific', 57],
            ['Zepto', 'zepto', 'grocery', 'https://www.zepto.com', ['zepto grocery'], ['IN'], 'country_specific', 58],
            ['Getir', 'getir', 'grocery', 'https://getir.com', ['getir market'], [], 'unverified', 59],
            ['Gopuff', 'gopuff', 'grocery', 'https://www.gopuff.com', ['go puff'], [], 'unverified', 60],
            ['Walmart Grocery', 'walmart-grocery', 'grocery', 'https://www.walmart.com/cp/grocery/', ['walmart grocery'], ['US'], 'country_specific', 61],

            // DIRECT SALES / SOCIAL COMMERCE
            ['Shopify', 'shopify', 'direct_sales', 'https://www.shopify.com', ['shopify store'], [], 'global', 62],
            ['WooCommerce', 'woocommerce', 'direct_sales', 'https://woocommerce.com', ['woo commerce'], [], 'global', 63],
            ['Wix Stores', 'wix-stores', 'direct_sales', 'https://www.wix.com/ecommerce/website', ['wix ecommerce'], [], 'global', 64],
            ['WhatsApp Business', 'whatsapp-business', 'social_commerce', 'https://business.whatsapp.com', ['whatsapp', 'wa business', 'wa'], [], 'global', 65],
            ['Instagram Shopping', 'instagram-shopping', 'social_commerce', 'https://www.instagram.com', ['instagram shop'], [], 'global', 66],
            ['Facebook Marketplace', 'facebook-marketplace', 'social_commerce', 'https://www.facebook.com/marketplace/', ['facebook shop'], [], 'global', 67],
            ['LINE Shopping', 'line-shopping', 'social_commerce', 'https://store.line.me', ['line shop'], [], 'unverified', 68],
            ['Website Sendiri', 'website-sendiri', 'direct_sales', null, ['website', 'webstore'], [], 'global', 69],
            ['Toko Offline', 'toko-offline', 'direct_sales', null, ['offline', 'toko fisik'], [], 'global', 70],
        ];

        foreach ($channels as [$name, $slug, $category, $website, $aliases, $countries, $coverage, $sortOrder]) {
            ChannelCatalog::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'search_text' => Str::lower(
                        implode(' ', array_merge([$name, $slug], $aliases))
                    ),
                    'category' => $category,
                    'website_url' => $website,
                    'aliases' => $aliases,
                    'country_codes' => $countries,
                    'country_search' => '|' . implode('|', $countries) . '|',
                    'coverage_type' => $coverage,
                    'integration_status' => 'not_configured',
                    'sort_order' => $sortOrder,
                    'is_active' => true,
                ]
            );
        }
    }
}