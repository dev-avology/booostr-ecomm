<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Term;
use App\Models\Price;
use App\Models\Category;
use App\Models\Location;
use App\Models\Getway;
use Cart;
use Session;
use Auth;
use Artesaos\SEOTools\Facades\SEOMeta;
use Artesaos\SEOTools\Facades\OpenGraph;
use Artesaos\SEOTools\Facades\TwitterCard;
use Artesaos\SEOTools\Facades\JsonLd;
use Artesaos\SEOTools\Facades\JsonLdMulti;
use Artesaos\SEOTools\Facades\SEOTools;
use Mail;
use App\Mail\ContactMail;
use Illuminate\Support\Facades\Validator;
use App\Models\User;
use App\Models\Option;
use DB;
use App\Models\Order;
use App\Models\Coupon;
use App\Models\ProductForm;
use App\Models\Ordermeta;
use App\Models\Orderstock;
use App\Models\EventTicket;
use Carbon\Carbon;
use Stripe\Stripe;
use Stripe\PaymentIntent;
use Stripe\Charge;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class CheckoutController extends Controller
{

    public function cart()
    {
        // $tax=optionfromcache('tax');
        // if ($tax == null) {
        //     $tax=0;
        // }

        // Cart::setGlobalTax($tax);

        $home_data=optionfromcache('cart_page');
        store_set_seo('Cart');
        $page_data=$home_data->meta ?? '';
        return view(baseview('cart'),['page_data' => $page_data]);
    }


    public function redirect_to_checkout(Request $request,$cartid,$redirect_url='/')
    {
        if (empty($cartid)) {
            return redirect()->to($redirect_url)->with(['type' => 'error','message' => 'Oops something went wrong']);
        }
        $domain=tenant('domain');
        if($request->has('guest')){
            $customer=[
                "guest"=>($request->guest??"")
            ];
        }else{
            $customer=[
                "name"=>($request->name??""),
                "email"=>($request->email),
                "phone"=>($request->phone??""),
                "address"=>($request->address??""),
                "city"=>($request->city??""),
                "state"=>($request->state??""),
                "country"=>($request->country??""),
                "zip"=>($request->zip??""),
                "wpuid"=>($request->wpuid??"")
            ];
        }

        return redirect()->to("//".$domain->domain.'/direct_checkout/'.$cartid.'/'.$redirect_url.'/?'.http_build_query($customer));

    }


    public function redirect_to_checkout_form(Request $request,$cartid,$redirect_url='/')
    {
        if (empty($cartid)) {
           // return redirect()->to($redirect_url)->with(['type' => 'error','message' => 'Oops something went wrong']);
            return response()->json(['type' => 'error',"status" => true, "message" => "Oops something went wrong", "url" => $redirect_url]);
        }
        $domain=tenant('domain');
        if($request->has('guest')){
            $customer=[
                "guest"=>($request->guest??"")
            ];
        }else{
            $customer=[
                "name"=>($request->name??""),
                "email"=>($request->email),
                "phone"=>($request->phone??""),
                "address"=>($request->address??""),
                "city"=>($request->city??""),
                "state"=>($request->state??""),
                "country"=>($request->country??""),
                "zip"=>($request->zip??""),
                "wpuid"=>($request->wpuid??"")
            ];
        }

       // $url = "https://".$domain->domain.'/direct_checkout_form/'.$cartid.'/'.$redirect_url.'/?'.http_build_query($customer);
        $url = "https://".$domain->domain.'/direct/checkout_form/'.$cartid.'/'.$redirect_url.'/?'.http_build_query($customer);

        return response()->json(["status" => true, "message" => "checkout url", "url" => $url]);

        //return redirect()->to();
    }


    public function direct_checkout_form(Request $request,$cartid='',$redirect_url='/'){
        Session::flush();

        $validator = Validator::make($request->all(), [
            'email' => 'required|string|email',
        ]);
        //  if ($validator->fails()) {
        //     return redirect()->away($redirect_url.'/?type=error&message='.$validator->errors()->first());
        // }

        $customer=[
            "name"=>($request->name??""),
            "email"=>($request->email),
            "phone"=>($request->phone??""),
            "address"=>($request->address??""),
            "city"=>($request->city??""),
            "state"=>($request->state??""),
            "country"=>($request->country??""),
            "zip"=>($request->zip??""),
            "wpuid"=>($request->wpuid??"")
        ];

        if($request->has('guest')){
            $customer["guest"]=($request->guest??"");
        }
         
        

        Session::put('customer_data',$customer);

       return redirect()->route('direct.checkout_form',['cartid'=>$cartid,'redirect_url'=>$redirect_url]);
    }

    public function direct_checkout_form_to(Request $request,$cartid='',$redirect_url='/')
    {
        Session::flush();

        $customer=[
            "name"=>($request->name??""),
            "email"=>($request->email),
            "phone"=>($request->phone??""),
            "address"=>($request->address??""),
            "city"=>($request->city??""),
            "state"=>($request->state??""),
            "country"=>($request->country??""),
            "zip"=>($request->zip??""),
            "wpuid"=>($request->wpuid??"")
        ];

        if($request->has('guest')){
            $customer["guest"]=($request->guest??"");
        }
         
        Session::put('customer_data',$customer);



        $decodedRedirectUrl = null;
        if (!empty($redirect_url) && $redirect_url !== '/') {
            $sanitizedRedirect = str_replace(['slash', '{slash}'], ['/', '/'], $redirect_url);
            $decoded = base64_decode($sanitizedRedirect, true);
            if ($decoded === false) {
                $decoded = base64_decode($sanitizedRedirect);
            }
            if (!empty($decoded)) {
                $decodedRedirectUrl = $decoded;
            }
        }

        if (!empty($decodedRedirectUrl)) {
            $redirect_url = $decodedRedirectUrl;
            Session::put('redirect_url', $redirect_url);
        } elseif (Session::has('redirect_url')) {
            $redirect_url = Session::get('redirect_url');
        } else {
            $redirect_url = "/";
            Session::put('redirect_url', $redirect_url);
        }

        if(Session::has('cartid')){
            Session::put('cartid',$cartid);
        }

       if(Session::has('customer_data')){
        $customer = Session::get('customer_data');
       }else{
         $redirect_url = str_replace('cart','store',$redirect_url);
         return redirect()->away($redirect_url);
       }   


        // $sata = $this->syncFormData('HQjnYclZmO', 138);

        // dd(json_decode($sata,true));

        Cart::instance($cartid);
        //load cart in session
        Cart::checkout_restore($cartid);
        if(Cart::content()->isEmpty()){
            return redirect()->away($redirect_url.'/?type=error&message=Oops Your cart is empty');
        }
       
        $club_info = tenant_club_info();
        $address = explode(',',$club_info['address']);
       // $store_state = trim($address[count($address)-2]);
        $store_state = isset($address[count($address)-2])?trim($address[count($address)-2]):'';

        if(isset($customer['state']) && ($customer['state'] == '' || $store_state !== trim($customer['state']))){
            $tax = 0;
            Cart::setGlobalTax($tax);
        }else{
            Cart::setGlobalTax(0);
           $content = Cart::content();
            if ($content && $content->count()) {
                $content->each(function ($item, $key) {
                   if($item->options->tax == 1){
                       $item->setTaxRate(getTaxRate());
                   }
                });
            }
        }


        $states_data = json_decode(file_get_contents(resource_path('us_states.json')),true);

        $order_settings=get_option('order_settings',true);
        if ($order_settings->shipping_amount_type != 'distance') {
            $locations=Location::where([['status',1]])->whereHas('shippings')->with('shippings')->get();
        }else{
            $locations=[];
        }
        $getways=Getway::where('status','!=',0)->where('namespace','=',\App\Lib\Stripe::class)->first();

        $order_method=$request->t ?? 'delivery';

        $invoice_data=optionfromcache('invoice_data');


        $home_data=optionfromcache('checkout_page');
        store_set_seo('Checkout');

        $page_data=$home_data->meta ?? '';

        $pickup_order=$order_settings->pickup_order ?? 'off';
        $pre_order=$order_settings->pre_order ?? 'off';
        $source_code=$order_settings->source_code ?? 'on';
        
        // Fetch all product types once
        $product_type = Category::where('type', 'product_type')
            ->select('id','slug','name')
            ->get();
        
        $p_types = $product_type->pluck('id')->all();
        
        $cartTermIds = Cart::instance('default')->content()->pluck('id')->all();
        
        $terms = Term::with('termcategories')
            ->whereIn('id', $cartTermIds)
            ->get();
        
        // Get flat product type IDs from cart
        $selected_product_type = $terms->flatMap(fn($term) => $term->termcategories
            ->pluck('category_id')
            ->intersect($p_types))->unique()->values()->all();
        
        $count = count($selected_product_type);
        
        // ✅ Determine order type
        $order_type = match (true) {
            $count > 1 => 'Mixed',
            $count === 1 => optional(
                $product_type->firstWhere('id', $selected_product_type[0])
            )->slug === 'digital_product' ? 'Digital' : 'Goods',
            default => 'Goods',
        };
        
       // dump($order_type);






        $payment_data['currency']   = $getways->currency_name ?? 'USD';
        $payment_data['test_mode']  = $getways->test_mode ?? 0;
        $payment_data['charge']     = $getways->charge ?? 0;
        $payment_data['getway_id']  = $getways->id ?? '';
        if (!empty($getways->data)) {
            foreach (json_decode($getways->data ?? '') ?? [] as $key => $info) {
                $payment_data[$key] = $info;
            };
         
           $payment_data['publishable_key'] = ($getways->test_mode == 1) ? $payment_data['test_publishable_key'] : $payment_data['publishable_key'];
           $payment_data['secret_key'] = ($getways->test_mode == 1) ? $payment_data['test_secret_key'] : $payment_data['secret_key'];
        }
      
        
       $free_shipping=Option::where('key','free_shipping')->first() ;

       $free_shipping = $free_shipping ? (int)$free_shipping->value : 0;

       $shipping_price = 0;
       
       $min_cart_total=Option::where('key','min_cart_total')->first();
       $min_cart_total = $min_cart_total ? (int)$min_cart_total->value : 100;

       $shipping_methods = null;
       $subtotal = Cart::subtotal();

       if($free_shipping){
       
         if((float)$subtotal >= (float)$min_cart_total){
                $shipping_methods = ['method_type'=>'free_shipping','label'=>'Free Shipping','pricing'=>0,'base_pricing'=>0];
                $shipping_price = 0;
            }
       }
       
       if(empty($shipping_methods)){
          $shipping_methods= json_decode(Option::where('key','shipping_method')->first()->value,true);

          if($shipping_methods['method_type'] == 'per_item'){

            $shipping_price = $shipping_methods['base_pricing'] + Cart::count() * $shipping_methods['pricing'];

        }else if($shipping_methods['method_type'] == 'weight_based'){

            $shipping_price = $shipping_methods['base_pricing'] + Cart::weight() * $shipping_methods['pricing'];

        }else if($shipping_methods['method_type'] == 'flat_rate'){


         if(is_array($shipping_methods['pricing'])){
             foreach($shipping_methods['pricing'] as $index){


            $from = (float)$index['from']??0;
            $to = (float) $index['to'] > 0 ?(float) $index['to']: PHP_INT_MAX;

            if($subtotal > $from && $subtotal <= $to){
                $shipping_price = (float)$index['price'];
            }
             }
         }

        }
       }

      

        $total =  Cart::total() + $shipping_price;

        $credit_card_fee = credit_card_fee($total);

        $booster_platform_fee = booster_club_chagre($total);

        $grand_total = $total + $credit_card_fee + $booster_platform_fee;
        
     
       // $grand_total = $total+$credit_card_fee + $booster_platform_fee;
       $cover_fee = $grand_total + $credit_card_fee + $booster_platform_fee;
         
       $credit_card_fee1 = credit_card_fee($cover_fee);

       $booster_platform_fee1 = booster_club_chagre($cover_fee);

       $cover_fee =  $credit_card_fee1 + $booster_platform_fee1;


        return view('store.checkout.checkout-form',['locations' => $locations, 'states_data' => $states_data, 'getways' => $getways, 'request' => $request, 'order_method' => $order_method, 'order_settings' => $order_settings, 'invoice_data' => $invoice_data, 'page_data' => $page_data, 'pickup_order' => $pickup_order, 'pre_order' => $pre_order, 'source_code' => $source_code, 'payment_data' => $payment_data, 'shipping_methods' => $shipping_methods, 'shipping_price' => $shipping_price, 'customer' => $customer, 'order_type' => $order_type, 'credit_card_fee' => $credit_card_fee, 'booster_platform_fee' => $booster_platform_fee, 'cover_fee' => $cover_fee]);
    }


    public function direct_checkout_to(Request $request,$cartid='',$redirect_url='/'){
        Session::flush();
        $validator = Validator::make($request->all(), [
            'email' => 'required|string|email',
        ]);
        //  if ($validator->fails()) {
        //     return redirect()->away($redirect_url.'/?type=error&message='.$validator->errors()->first());
        // }

        $customer=[
            "name"=>($request->name??""),
            "email"=>($request->email),
            "phone"=>($request->phone??""),
            "address"=>($request->address??""),
            "city"=>($request->city??""),
            "state"=>($request->state??""),
            "country"=>($request->country??""),
            "zip"=>($request->zip??""),
            "wpuid"=>($request->wpuid??"")
        ];

        if($request->has('guest')){
            $customer["guest"]=($request->guest??"");
        }
         
        

        Session::put('customer_data',$customer);

       return redirect()->route('direct.checkout',['cartid'=>$cartid,'redirect_url'=>$redirect_url]);
    }

    public function direct_checkout(Request $request,$cartid='',$redirect_url='/')
    {

        $decodedRedirectUrl = null;
        if (!empty($redirect_url) && $redirect_url !== '/') {
            $sanitizedRedirect = str_replace(['slash', '{slash}'], ['/', '/'], $redirect_url);
            $decoded = base64_decode($sanitizedRedirect, true);
            if ($decoded === false) {
                $decoded = base64_decode($sanitizedRedirect);
            }
            if (!empty($decoded)) {
                $decodedRedirectUrl = $decoded;
            }
        }

        if (!empty($decodedRedirectUrl)) {
            $redirect_url = $decodedRedirectUrl;
            Session::put('redirect_url', $redirect_url);
        } elseif (Session::has('redirect_url')) {
            $redirect_url = Session::get('redirect_url');
        } else {
            $redirect_url = "/";
            Session::put('redirect_url', $redirect_url);
        }

        if(Session::has('cartid')){
            Session::put('cartid',$cartid);
        }

       if(Session::has('customer_data')){
        $customer = Session::get('customer_data');
       }else{
         $redirect_url = str_replace('cart','store',$redirect_url);
         return redirect()->away($redirect_url);
       }   


        // $sata = $this->syncFormData('HQjnYclZmO', 138);

        // dd(json_decode($sata,true));

        Cart::instance($cartid);
        //load cart in session
        Cart::checkout_restore($cartid);
        if(Cart::content()->isEmpty()){
            return redirect()->away($redirect_url.'/?type=error&message=Oops Your cart is empty');
        }
       
        $club_info = tenant_club_info();
        $address = explode(',',$club_info['address']);
       // $store_state = trim($address[count($address)-2]);
        $store_state = isset($address[count($address)-2])?trim($address[count($address)-2]):'';

        if(isset($customer['state']) && ($customer['state'] == '' || $store_state !== trim($customer['state']))){
            $tax = 0;
            Cart::setGlobalTax($tax);
        }else{
            Cart::setGlobalTax(0);
           $content = Cart::content();
            if ($content && $content->count()) {
                $content->each(function ($item, $key) {
                   if($item->options->tax == 1){
                       $item->setTaxRate(getTaxRate());
                   }
                });
            }
        }


        $states_data = json_decode(file_get_contents(resource_path('us_states.json')),true);

        $order_settings=get_option('order_settings',true);
        if ($order_settings->shipping_amount_type != 'distance') {
            $locations=Location::where([['status',1]])->whereHas('shippings')->with('shippings')->get();
        }else{
            $locations=[];
        }
        $getways=Getway::where('status','!=',0)->where('namespace','=',\App\Lib\Stripe::class)->first();

        $order_method=$request->t ?? 'delivery';

        $invoice_data=optionfromcache('invoice_data');


        $home_data=optionfromcache('checkout_page');
        store_set_seo('Checkout');

        $page_data=$home_data->meta ?? '';

        $pickup_order=$order_settings->pickup_order ?? 'off';
        $pre_order=$order_settings->pre_order ?? 'off';
        $source_code=$order_settings->source_code ?? 'on';
        
        // Fetch all product types once
        $product_type = Category::where('type', 'product_type')
            ->select('id','slug','name')
            ->get();
        
        $p_types = $product_type->pluck('id')->all();
        
        $cartTermIds = Cart::instance('default')->content()->pluck('id')->all();
        
        $terms = Term::with('termcategories')
            ->whereIn('id', $cartTermIds)
            ->get();
        
        // Get flat product type IDs from cart
        $selected_product_type = $terms->flatMap(fn($term) => $term->termcategories
            ->pluck('category_id')
            ->intersect($p_types))->unique()->values()->all();
        
        $count = count($selected_product_type);
        
        // ✅ Determine order type
        $order_type = match (true) {
            $count > 1 => 'Mixed',
            $count === 1 => optional(
                $product_type->firstWhere('id', $selected_product_type[0])
            )->slug === 'digital_product' ? 'Digital' : 'Goods',
            default => 'Goods',
        };
        
       // dump($order_type);






        $payment_data['currency']   = $getways->currency_name ?? 'USD';
        $payment_data['test_mode']  = $getways->test_mode ?? 0;
        $payment_data['charge']     = $getways->charge ?? 0;
        $payment_data['getway_id']  = $getways->id ?? '';
        if (!empty($getways->data)) {
            foreach (json_decode($getways->data ?? '') ?? [] as $key => $info) {
                $payment_data[$key] = $info;
            };
         
           $payment_data['publishable_key'] = ($getways->test_mode == 1) ? $payment_data['test_publishable_key'] : $payment_data['publishable_key'];
           $payment_data['secret_key'] = ($getways->test_mode == 1) ? $payment_data['test_secret_key'] : $payment_data['secret_key'];
        }
      
        
       $free_shipping=Option::where('key','free_shipping')->first() ;

       $free_shipping = $free_shipping ? (int)$free_shipping->value : 0;

       $shipping_price = 0;
       
       $min_cart_total=Option::where('key','min_cart_total')->first();
       $min_cart_total = $min_cart_total ? (int)$min_cart_total->value : 100;

       $shipping_methods = null;
       $subtotal = Cart::subtotal();

       if($free_shipping){
       
         if((float)$subtotal >= (float)$min_cart_total){
                $shipping_methods = ['method_type'=>'free_shipping','label'=>'Free Shipping','pricing'=>0,'base_pricing'=>0];
                $shipping_price = 0;
            }
       }
       
       if(empty($shipping_methods)){
          $shipping_methods= json_decode(Option::where('key','shipping_method')->first()->value,true);

          if($shipping_methods['method_type'] == 'per_item'){

            $shipping_price = $shipping_methods['base_pricing'] + Cart::count() * $shipping_methods['pricing'];

        }else if($shipping_methods['method_type'] == 'weight_based'){

            $shipping_price = $shipping_methods['base_pricing'] + Cart::weight() * $shipping_methods['pricing'];

        }else if($shipping_methods['method_type'] == 'flat_rate'){


         if(is_array($shipping_methods['pricing'])){
             foreach($shipping_methods['pricing'] as $index){


            $from = (float)$index['from']??0;
            $to = (float) $index['to'] > 0 ?(float) $index['to']: PHP_INT_MAX;

            if($subtotal > $from && $subtotal <= $to){
                $shipping_price = (float)$index['price'];
            }
             }
         }

        }
       }

      

        $total =  Cart::total() + $shipping_price;

        $credit_card_fee = credit_card_fee($total);

        $booster_platform_fee = booster_club_chagre($total);

        // $grand_total = $total;
        $grand_total = $total+$credit_card_fee + $booster_platform_fee;
        
       $cover_fee = $grand_total + $credit_card_fee + $booster_platform_fee;
         
       $credit_card_fee1 = credit_card_fee($cover_fee);

       $booster_platform_fee1 = booster_club_chagre($cover_fee);

       $cover_fee =  $credit_card_fee1 + $booster_platform_fee1;


        return view('store.checkout.checkout',['locations' => $locations, 'states_data' => $states_data, 'getways' => $getways, 'request' => $request, 'order_method' => $order_method, 'order_settings' => $order_settings, 'invoice_data' => $invoice_data, 'page_data' => $page_data, 'pickup_order' => $pickup_order, 'pre_order' => $pre_order, 'source_code' => $source_code, 'payment_data' => $payment_data, 'shipping_methods' => $shipping_methods, 'shipping_price' => $shipping_price, 'customer' => $customer, 'order_type' => $order_type, 'credit_card_fee' => $credit_card_fee, 'booster_platform_fee' => $booster_platform_fee, 'cover_fee' => $cover_fee]);
    }

    public function subdomainCheckout(Request $request)
    {
        Cart::instance('default');

        if (Cart::count() == 0) {
            return redirect('/')->with('error', 'Oops, your cart is empty');
        }

        Session::put('cartid', 'default');
        Session::put('url.intended', url('/checkout'));
        Session::put('redirect_url', url('/'));
        Session::put('is_standalone_checkout', true);

        if ($request->has('guest')) {
            Session::put('is_guest', true);
        }

        // If user is not logged in and not guest, show the Pre-Checkout Gate
        if (!Auth::check() && !Session::get('is_guest')) {
            store_set_seo('Checkout');
            return view('store.checkout.pre-checkout');
        }

        // Build customer data
        if (Auth::check()) {
            $user = Auth::user();
            $meta = !empty($user->meta) ? json_decode($user->meta, true) : [];
            $customer = [
                "name"    => $user->name ?? '',
                "email"   => $user->email ?? '',
                "phone"   => $user->phone ?? ($meta['phone'] ?? ''),
                "address" => $meta['address'] ?? '',
                "city"    => $meta['city'] ?? '',
                "state"   => $meta['state'] ?? '',
                "country" => $meta['country'] ?? 'USA',
                "zip"     => $meta['zip'] ?? '',
                "wpuid"   => $meta['wpuid'] ?? '',
                "guest"   => "0",
            ];
            Session::put('customer_data', $customer);
        } elseif (Session::has('customer_data')) {
            $customer = Session::get('customer_data');
        } else {
            $customer = [
                "name"    => $request->name ?? '',
                "email"   => $request->email ?? '',
                "phone"   => $request->phone ?? '',
                "address" => $request->address ?? '',
                "city"    => $request->city ?? '',
                "state"   => $request->state ?? '',
                "country" => $request->country ?? 'USA',
                "zip"     => $request->zip ?? '',
                "wpuid"   => $request->wpuid ?? '',
                "guest"   => "1",
            ];
            Session::put('customer_data', $customer);
        }

        $club_info = tenant_club_info();
        $address = explode(',', $club_info['address'] ?? '');
        $store_state = isset($address[count($address) - 2]) ? trim($address[count($address) - 2]) : '';

        if (isset($customer['state']) && ($customer['state'] == '' || $store_state !== trim($customer['state']))) {
            $tax = 0;
            Cart::setGlobalTax($tax);
        } else {
            Cart::setGlobalTax(0);
            $content = Cart::content();
            if ($content && $content->count()) {
                $content->each(function ($item, $key) {
                    if ($item->options->tax == 1) {
                        $item->setTaxRate(getTaxRate());
                    }
                });
            }
        }

        $states_data = json_decode(file_get_contents(resource_path('us_states.json')), true);

        $order_settings = get_option('order_settings', true);
        if ($order_settings->shipping_amount_type != 'distance') {
            $locations = Location::where([['status', 1]])->whereHas('shippings')->with('shippings')->get();
        } else {
            $locations = [];
        }
        $getways = Getway::where('status', '!=', 0)->where('namespace', '=', \App\Lib\Stripe::class)->first();

        $order_method = $request->t ?? 'delivery';

        $invoice_data = optionfromcache('invoice_data');

        $home_data = optionfromcache('checkout_page');
        store_set_seo('Checkout');

        $page_data = $home_data->meta ?? '';

        $pickup_order = $order_settings->pickup_order ?? 'off';
        $pre_order = $order_settings->pre_order ?? 'off';
        $source_code = $order_settings->source_code ?? 'on';

        // Fetch all product types once
        $product_type = Category::where('type', 'product_type')
            ->select('id', 'slug', 'name')
            ->get();

        $p_types = $product_type->pluck('id')->all();

        $cartTermIds = Cart::instance('default')->content()->pluck('id')->all();

        $terms = Term::with('termcategories')
            ->whereIn('id', $cartTermIds)
            ->get();

        // Get flat product type IDs from cart
        $selected_product_type = $terms->flatMap(fn($term) => $term->termcategories
            ->pluck('category_id')
            ->intersect($p_types))->unique()->values()->all();

        $count = count($selected_product_type);

        $order_type = match (true) {
            $count > 1 => 'Mixed',
            $count === 1 => optional(
                $product_type->firstWhere('id', $selected_product_type[0])
            )->slug === 'digital_product' ? 'Digital' : 'Goods',
            default => 'Goods',
        };

        $hasOnlyEventTickets = true;

        foreach (Cart::instance('default')->content() as $cartItem) {
            $productKind = DB::table('termmetas')
                ->where('term_id', $cartItem->id)
                ->where('key', 'product_kind')
                ->value('value');

            if (trim((string) $productKind) !== 'event_ticket') {
                $hasOnlyEventTickets = false;
                break;
            }
        }

        if ($hasOnlyEventTickets) {
            $order_type = 'Digital';
        }

        $payment_data = [];
        $payment_data['currency']   = $getways->currency_name ?? 'USD';
        $payment_data['test_mode']  = $getways->test_mode ?? 0;
        $payment_data['charge']     = $getways->charge ?? 0;
        $payment_data['getway_id']  = $getways->id ?? '';
        if (!empty($getways->data)) {
            foreach (json_decode($getways->data ?? '') ?? [] as $key => $info) {
                $payment_data[$key] = $info;
            }

            $payment_data['publishable_key'] = ($getways->test_mode == 1) ? ($payment_data['test_publishable_key'] ?? '') : ($payment_data['publishable_key'] ?? '');
            $payment_data['secret_key'] = ($getways->test_mode == 1) ? ($payment_data['test_secret_key'] ?? '') : ($payment_data['secret_key'] ?? '');
        }

        $free_shipping = Option::where('key', 'free_shipping')->first();
        $free_shipping = $free_shipping ? (int) $free_shipping->value : 0;

        $shipping_price = 0;

        $min_cart_total = Option::where('key', 'min_cart_total')->first();
        $min_cart_total = $min_cart_total ? (int) $min_cart_total->value : 100;

        $shipping_methods = null;
        $subtotal = Cart::subtotal();

        if ($free_shipping) {
            if ((float) $subtotal >= (float) $min_cart_total) {
                $shipping_methods = ['method_type' => 'free_shipping', 'label' => 'Free Shipping', 'pricing' => 0, 'base_pricing' => 0];
                $shipping_price = 0;
            }
        }

        if (empty($shipping_methods)) {
            $shipping_option = Option::where('key', 'shipping_method')->first();
            $shipping_methods = $shipping_option ? json_decode($shipping_option->value, true) : [];

            if (!empty($shipping_methods['method_type'])) {
                if ($shipping_methods['method_type'] == 'per_item') {
                    $shipping_price = ($shipping_methods['base_pricing'] ?? 0) + Cart::count() * ($shipping_methods['pricing'] ?? 0);
                } else if ($shipping_methods['method_type'] == 'weight_based') {
                    $shipping_price = ($shipping_methods['base_pricing'] ?? 0) + Cart::weight() * ($shipping_methods['pricing'] ?? 0);
                } else if ($shipping_methods['method_type'] == 'flat_rate') {
                    if (is_array($shipping_methods['pricing'] ?? null)) {
                        foreach ($shipping_methods['pricing'] as $index) {
                            $from = (float) ($index['from'] ?? 0);
                            $to = (float) ($index['to'] ?? 0) > 0 ? (float) $index['to'] : PHP_INT_MAX;
                            if ($subtotal > $from && $subtotal <= $to) {
                                $shipping_price = (float) ($index['price'] ?? 0);
                            }
                        }
                    }
                }
            }
        }

        $pickup_details = [];
        $allow_inperson_pickup = 0;

        $inperson_pickup = Option::where('key', 'inperson_pickup_details')->first();
        if ($inperson_pickup && !empty($inperson_pickup->value)) {
            $pickup_details = json_decode($inperson_pickup->value, true) ?: [];
            $allow_inperson_pickup = (int) ($pickup_details['enabled'] ?? 0);
        }

        $shipping_options = [];

        if ($order_type === 'Digital') {
            $shipping_price = 0;
            $shipping_options[] = [
                'key'   => 'digital_delivery',
                'label' => 'Digital Delivery',
                'price' => 0,
                'info'  => [
                    'method_type' => 'digital_delivery',
                    'label' => 'Digital Delivery',
                    'pricing' => 0,
                    'base_pricing' => 0,
                ],
            ];
        } else {
            if (!empty($shipping_methods) && !empty($shipping_methods['method_type'])) {
                $shipping_options[] = [
                    'key'   => $shipping_methods['method_type'],
                    'label' => $shipping_methods['label'] ?? 'Standard Shipping',
                    'price' => (float) $shipping_price,
                    'info'  => $shipping_methods,
                ];
            }

            if ($allow_inperson_pickup === 1) {
                $shipping_options[] = [
                    'key' => 'inperson_pickup',
                    'label' => 'In-Person Pick Up',
                    'price' => 0,
                    'info' => [
                        'method_type' => 'inperson_pickup',
                        'label' => 'In-Person Pick Up',
                        'pricing' => 0,
                        'base_pricing' => 0,
                        'details' => $pickup_details
                    ],
                ];
            }
        }

        $ticket_fee_total = 0;

        foreach (Cart::instance('default')->content() as $cartItem) {
            $productKind = DB::table('termmetas')
                ->where('term_id', $cartItem->id)
                ->where('key', 'product_kind')
                ->value('value');

            $ticketFee = DB::table('termmetas')
                ->where('term_id', $cartItem->id)
                ->where('key', 'ticket_fee')
                ->value('value');

            if (trim((string) $productKind) === 'event_ticket') {
                $ticket_fee_total += ((float) ($ticketFee ?: 0.75)) * (int) $cartItem->qty;
            }
        }
        $total = ((float) str_replace(',', '', Cart::total())) + $shipping_price;

        $credit_card_fee = credit_card_fee($total);
        $booster_platform_fee = booster_club_chagre($total);

        $fee_base = $total + $credit_card_fee + $booster_platform_fee;
        $credit_card_fee1 = credit_card_fee($fee_base);
        $booster_platform_fee1 = booster_club_chagre($fee_base);
        $cover_fee = $credit_card_fee1 + $booster_platform_fee1;

        return view('store.checkout.new-checkout', ['locations' => $locations, 'states_data' => $states_data, 'getways' => $getways, 'request' => $request, 'order_method' => $order_method, 'order_settings' => $order_settings, 'invoice_data' => $invoice_data, 'page_data' => $page_data, 'pickup_order' => $pickup_order, 'pre_order' => $pre_order, 'source_code' => $source_code, 'payment_data' => $payment_data, 'shipping_methods' => $shipping_methods, 'shipping_price' => $shipping_price, 'customer' => $customer, 'order_type' => $order_type, 'credit_card_fee' => $credit_card_fee, 'booster_platform_fee' => $booster_platform_fee, 'cover_fee' => $cover_fee, 'shipping_options' => $shipping_options, 'pickup_details' => $pickup_details, 'allow_inperson_pickup' => $allow_inperson_pickup, 'ticket_fee_total' => $ticket_fee_total]);
    }


    public function direct_new_checkout(Request $request,$cartid='',$redirect_url='/')
    {
        Session::forget('is_standalone_checkout');

        $decodedRedirectUrl = null;
        if (!empty($redirect_url) && $redirect_url !== '/') {
            $sanitizedRedirect = str_replace(['slash', '{slash}'], ['/', '/'], $redirect_url);
            $decoded = base64_decode($sanitizedRedirect, true);
            if ($decoded === false) {
                $decoded = base64_decode($sanitizedRedirect);
            }
            if (!empty($decoded)) {
                $decodedRedirectUrl = $decoded;
            }
        }

        if (!empty($decodedRedirectUrl)) {
            $redirect_url = $decodedRedirectUrl;
            Session::put('redirect_url', $redirect_url);
        } elseif (Session::has('redirect_url')) {
            $redirect_url = Session::get('redirect_url');
        } else {
            $redirect_url = "/";
            Session::put('redirect_url', $redirect_url);
        }

        if(Session::has('cartid')){
            Session::put('cartid',$cartid);
        }

      if (Session::has('customer_data')) {
        $customer = Session::get('customer_data');
    } else {
        $customer = [
            "name"    => $request->name ?? '',
            "email"   => $request->email ?? '',
            "phone"   => $request->phone ?? '',
            "address" => $request->address ?? '',
            "city"    => $request->city ?? '',
            "state"   => $request->state ?? '',
            "country" => $request->country ?? 'USA',
            "zip"     => $request->zip ?? '',
            "wpuid"   => $request->wpuid ?? '',
        ];

        if ($request->has('guest')) {
            $customer["guest"] = "1";
        }

        Session::put('customer_data', $customer);
    }

        // $sata = $this->syncFormData('HQjnYclZmO', 138);

        // dd(json_decode($sata,true));

        Cart::instance($cartid);
        //load cart in session
        Cart::checkout_restore($cartid);
        if(Cart::content()->isEmpty()){
            return redirect()->away($redirect_url.'/?type=error&message=Oops Your cart is empty');
        }
       
        $club_info = tenant_club_info();
        $address = explode(',',$club_info['address']);
       // $store_state = trim($address[count($address)-2]);
        $store_state = isset($address[count($address)-2])?trim($address[count($address)-2]):'';

        if(isset($customer['state']) && ($customer['state'] == '' || $store_state !== trim($customer['state']))){
            $tax = 0;
            Cart::setGlobalTax($tax);
        }else{
            Cart::setGlobalTax(0);
           $content = Cart::content();
            if ($content && $content->count()) {
                $content->each(function ($item, $key) {
                   if($item->options->tax == 1){
                       $item->setTaxRate(getTaxRate());
                   }
                });
            }
        }


        $states_data = json_decode(file_get_contents(resource_path('us_states.json')),true);

        $order_settings=get_option('order_settings',true);
        if ($order_settings->shipping_amount_type != 'distance') {
            $locations=Location::where([['status',1]])->whereHas('shippings')->with('shippings')->get();
        }else{
            $locations=[];
        }
        $getways=Getway::where('status','!=',0)->where('namespace','=',\App\Lib\Stripe::class)->first();

        $order_method=$request->t ?? 'delivery';

        $invoice_data=optionfromcache('invoice_data');


        $home_data=optionfromcache('checkout_page');
        store_set_seo('Checkout');

        $page_data=$home_data->meta ?? '';

        $pickup_order=$order_settings->pickup_order ?? 'off';
        $pre_order=$order_settings->pre_order ?? 'off';
        $source_code=$order_settings->source_code ?? 'on';
        
        // Fetch all product types once
        $product_type = Category::where('type', 'product_type')
            ->select('id','slug','name')
            ->get();
        
        $p_types = $product_type->pluck('id')->all();
        
        $cartTermIds = Cart::instance('default')->content()->pluck('id')->all();
        
        $terms = Term::with('termcategories')
            ->whereIn('id', $cartTermIds)
            ->get();
        
        // Get flat product type IDs from cart
        $selected_product_type = $terms->flatMap(fn($term) => $term->termcategories
            ->pluck('category_id')
            ->intersect($p_types))->unique()->values()->all();
        
        $count = count($selected_product_type);
        
        // ✅ Determine order type
        $order_type = match (true) {
            $count > 1 => 'Mixed',
            $count === 1 => optional(
                $product_type->firstWhere('id', $selected_product_type[0])
            )->slug === 'digital_product' ? 'Digital' : 'Goods',
            default => 'Goods',
        };
        
       // dump($order_type);

        $hasOnlyEventTickets = true;
        
        foreach (Cart::instance('default')->content() as $cartItem) {
        
            $productKind = DB::table('termmetas')
                ->where('term_id', $cartItem->id)
                ->where('key', 'product_kind')
                ->value('value');
        
            if (trim((string) $productKind) !== 'event_ticket') {
                $hasOnlyEventTickets = false;
                break;
            }
        }
        
        if ($hasOnlyEventTickets) {
            $order_type = 'Digital';
        }



        $payment_data['currency']   = $getways->currency_name ?? 'USD';
        $payment_data['test_mode']  = $getways->test_mode ?? 0;
        $payment_data['charge']     = $getways->charge ?? 0;
        $payment_data['getway_id']  = $getways->id ?? '';
        if (!empty($getways->data)) {
            foreach (json_decode($getways->data ?? '') ?? [] as $key => $info) {
                $payment_data[$key] = $info;
            };
         
           $payment_data['publishable_key'] = ($getways->test_mode == 1) ? $payment_data['test_publishable_key'] : $payment_data['publishable_key'];
           $payment_data['secret_key'] = ($getways->test_mode == 1) ? $payment_data['test_secret_key'] : $payment_data['secret_key'];
        }
      
        
       $free_shipping=Option::where('key','free_shipping')->first() ;

       $free_shipping = $free_shipping ? (int)$free_shipping->value : 0;

       $shipping_price = 0;
       
       $min_cart_total=Option::where('key','min_cart_total')->first();
       $min_cart_total = $min_cart_total ? (int)$min_cart_total->value : 100;

       $shipping_methods = null;
       $subtotal = Cart::subtotal();

       if($free_shipping){
       
         if((float)$subtotal >= (float)$min_cart_total){
                $shipping_methods = ['method_type'=>'free_shipping','label'=>'Free Shipping','pricing'=>0,'base_pricing'=>0];
                $shipping_price = 0;
            }
       }
       
       if(empty($shipping_methods)){
          $shipping_methods= json_decode(Option::where('key','shipping_method')->first()->value,true);

          if($shipping_methods['method_type'] == 'per_item'){

            $shipping_price = $shipping_methods['base_pricing'] + Cart::count() * $shipping_methods['pricing'];

        }else if($shipping_methods['method_type'] == 'weight_based'){

            $shipping_price = $shipping_methods['base_pricing'] + Cart::weight() * $shipping_methods['pricing'];

        }else if($shipping_methods['method_type'] == 'flat_rate'){


         if(is_array($shipping_methods['pricing'])){
             foreach($shipping_methods['pricing'] as $index){


            $from = (float)$index['from']??0;
            $to = (float) $index['to'] > 0 ?(float) $index['to']: PHP_INT_MAX;

            if($subtotal > $from && $subtotal <= $to){
                $shipping_price = (float)$index['price'];
            }
             }
         }

        }
       }

        // ===== In-Person Pickup settings () =====
        $pickup_details = [];
        $allow_inperson_pickup = 0;
        
        $inperson_pickup = Option::where('key', 'inperson_pickup_details')->first();
        
        if ($inperson_pickup && !empty($inperson_pickup->value)) {
            $pickup_details = json_decode($inperson_pickup->value, true) ?: [];
            $allow_inperson_pickup = (int)($pickup_details['enabled'] ?? 0);
        }
        
        if ($order_type === 'Digital') {
            $shipping_price = 0;
            $shipping_options = [];
        }
        
        $shipping_options = [];
        
        if ($order_type === 'Digital') {
            $shipping_price = 0;
        
            $shipping_options[] = [
                'key'   => 'digital_delivery',
                'label' => 'Digital Delivery',
                'price' => 0,
                'info'  => [
                    'method_type' => 'digital_delivery',
                    'label' => 'Digital Delivery',
                    'pricing' => 0,
                    'base_pricing' => 0,
                ],
            ];
        } else {
            $shipping_options[] = [
                'key'   => $shipping_methods['method_type'],
                'label' => $shipping_methods['label'],
                'price' => (float) $shipping_price,
                'info'  => $shipping_methods,
            ];
        
            if ($allow_inperson_pickup === 1) {
                $shipping_options[] = [
                    'key' => 'inperson_pickup',
                    'label' => 'In-Person Pick Up',
                    'price' => 0,
                    'info' => [
                        'method_type' => 'inperson_pickup',
                        'label' => 'In-Person Pick Up',
                        'pricing' => 0,
                        'base_pricing' => 0,
                        'details' => $pickup_details
                    ],
                ];
            }
        }
        
        $ticket_fee_total = 0;

        foreach (Cart::instance('default')->content() as $cartItem) {
        
            $productKind = DB::table('termmetas')
                ->where('term_id', $cartItem->id)
                ->where('key', 'product_kind')
                ->value('value');
        
            $ticketFee = DB::table('termmetas')
                ->where('term_id', $cartItem->id)
                ->where('key', 'ticket_fee')
                ->value('value');
        
            if (trim((string) $productKind) === 'event_ticket') {
                $ticket_fee_total += ((float) ($ticketFee ?: 0.75)) * (int) $cartItem->qty;
            }
        }
        $total = ((float) str_replace(',', '', Cart::total())) + $shipping_price;

        // $total =  Cart::total() + $shipping_price+$ticket_fee_total;

        $credit_card_fee = credit_card_fee($total);

        $booster_platform_fee = booster_club_chagre($total);

    //   $grand_total = $total;
        // $grand_total = $total+$credit_card_fee + $booster_platform_fee;

     $fee_base = $total + $credit_card_fee + $booster_platform_fee;
    //   $cover_fee = $grand_total + $credit_card_fee + $booster_platform_fee;

       $credit_card_fee1 = credit_card_fee($fee_base);
    
       $booster_platform_fee1 = booster_club_chagre($fee_base);

       $cover_fee =  $credit_card_fee1 + $booster_platform_fee1;
       


        return view('store.checkout.new-checkout',['locations' => $locations, 'states_data' => $states_data, 'getways' => $getways, 'request' => $request, 'order_method' => $order_method, 'order_settings' => $order_settings, 'invoice_data' => $invoice_data, 'page_data' => $page_data, 'pickup_order' => $pickup_order, 'pre_order' => $pre_order, 'source_code' => $source_code, 'payment_data' => $payment_data, 'shipping_methods' => $shipping_methods, 'shipping_price' => $shipping_price, 'customer' => $customer, 'order_type' => $order_type, 'credit_card_fee' => $credit_card_fee, 'booster_platform_fee' => $booster_platform_fee, 'cover_fee' => $cover_fee, 'shipping_options' => $shipping_options, 'pickup_details' => $pickup_details, 'allow_inperson_pickup' => $allow_inperson_pickup, 'ticket_fee_total' => $ticket_fee_total]);
    }

    public function newMakeOrder(Request $request)
    {


        $redirect_url=Session::has('redirect_url')?Session::get('redirect_url'):'https://www.boostr.co';

        if(Cart::content()->isEmpty()){
            return redirect()->away($redirect_url.'/?type=error&message=Oops Your cart is empty');
        }

       $request->validate([
            'name' => 'required|max:50',
            'email' => 'required|email|max:50',
            'phone' => 'required|max:20',
            'shipping_method' => 'required',
       ]);

       $sms_consent = $request->has('sms_consent') ? 1 : 0;

       $order_method='delivery';
       $notify_driver='mail';
       $order_settings=get_option('order_settings',true);

       // add discount
        $subtotal = Cart::subtotal();
     
        $shipping_price = 0;
        
        $hasOnlyEventTickets = true;

        foreach (Cart::instance('default')->content() as $cartItem) {
            $productKind = DB::table('termmetas')
                ->where('term_id', $cartItem->id)
                ->where('key', 'product_kind')
                ->value('value');
        
            if (trim((string) $productKind) !== 'event_ticket') {
                $hasOnlyEventTickets = false;
                break;
            }
        }
        
        if ($hasOnlyEventTickets) {
            $shipping_price = 0;
            $shipping_method_label = 'Digital Delivery';
            $order_method = 'digital';
        }

       
         $pickup_details = [];
        $allow_inperson_pickup = 0;
        
        $inperson_pickup = Option::where('key', 'inperson_pickup_details')->first();
        if ($inperson_pickup && !empty($inperson_pickup->value)) {
            $pickup_details = json_decode($inperson_pickup->value, true) ?? [];
            $allow_inperson_pickup = (int)($pickup_details['enabled'] ?? 0);
        }
        
        
        if (!$hasOnlyEventTickets && !empty($request->shipping_method)) {
            
        // ✅ In-Person Pickup selected
        if ($request->shipping_method === 'inperson_pickup' && $allow_inperson_pickup === 1) {
            $shipping_price = 0;
            $shipping_method_label = 'In-Person Pick Up';
            $order_method = 'pickup';   // important
        }
        // ✅ Free shipping
        else if ($request->shipping_method === 'free_shipping') {
            $shipping_price = 0;
            $shipping_method_label = 'Free Shipping';
            $order_method = 'delivery';
        }
        // ✅ Digital delivery
        else if ($request->shipping_method === 'digital_delivery') {
            $shipping_price = 0;
            $shipping_method_label = 'Digital Delivery';
            $order_method = 'digital';
        }
        // ✅ Normal delivery shipping methods
        else {
            $order_method = 'delivery';

            $shippingDetails = json_decode(Option::where('key','shipping_method')->first()->value,true);

            if ($shippingDetails['method_type'] == 'per_item') {
                $shipping_price = $shippingDetails['base_pricing'] + Cart::count() * $shippingDetails['pricing'];
                $shipping_method_label = $shippingDetails['label'];

            } else if ($shippingDetails['method_type'] == 'weight_based') {
                $shipping_price = $shippingDetails['base_pricing'] + Cart::weight() * $shippingDetails['pricing'];
                $shipping_method_label = $shippingDetails['label'];

            } else if ($shippingDetails['method_type'] == 'flat_rate') {
                if (is_array($shippingDetails['pricing'])) {
                    foreach ($shippingDetails['pricing'] as $index) {
                        $from = (float)($index['from'] ?? 0);
                        $to   = ((float)($index['to'] ?? 0) > 0) ? (float)$index['to'] : PHP_INT_MAX;

                        if ($subtotal > $from && $subtotal <= $to) {
                            $shipping_price = (float)$index['price'];
                            $shipping_method_label = $shippingDetails['label'];
                        }
                    }
                }
            }
        }

        } else {
            $order_method = 'delivery';
        }

        if ($hasOnlyEventTickets) {
            $shipping_price = 0;
            $shipping_method_label = 'Digital Delivery';
            $order_method = 'digital';
        }

        
        // if (Session::has('couponDiscount')) {
        //     $sessionDiscountArr = Session::get('couponDiscount');
        //     $total_amount = number_format($sessionDiscountArr['totalDiscount'],2);

        // } else {
        //     // $subtotal = Cart::subtotal();
        //     $total_amount=str_replace(',','',Cart::total());
        // }

        
       $subtotal = Cart::subtotal();
       $total_amount=str_replace(',','',Cart::total());
       $tax = Cart::tax();

       $ticket_fee_total = 0;

       foreach (Cart::instance('default')->content() as $cartItem) {
       
           $productKind = DB::table('termmetas')
               ->where('term_id', $cartItem->id)
               ->where('key', 'product_kind')
               ->value('value');
       
           $ticketFee = DB::table('termmetas')
               ->where('term_id', $cartItem->id)
               ->where('key', 'ticket_fee')
               ->value('value');
       
           if (trim((string) $productKind) === 'event_ticket') {
               $ticket_fee_total += ((float) ($ticketFee ?: 0.75)) * (int) $cartItem->qty;
           }
       }

       $total_discount=str_replace(',','',Cart::discount());

       $total_amount = (float) $total_amount + $shipping_price;

       if ($request->input('payment_method') === 'cash_check'
           && (!function_exists('is_allow_cash_check_payment') || !is_allow_cash_check_payment())) {
           return redirect()->back()->with('error', 'Cash/Check payment option is no longer available. Please refresh the page.');
       }

       $isCashCheck = ($request->input('payment_method') === 'cash_check')
           && function_exists('is_allow_cash_check_payment')
           && is_allow_cash_check_payment();

       if ($isCashCheck) {
           $credit_card_fee = 0;
           $booster_platform_fee = 0;
           $coverFeeEnabled = false;
           $cover_fee = 0;
       } else {
           $credit_card_fee = credit_card_fee($total_amount);

           $booster_platform_fee = booster_club_chagre($total_amount);

           $coverFeeEnabled = !empty($request->cover_fee_checkbox) || (function_exists('is_club_processing_fee_required') && is_club_processing_fee_required());

           $cover_fee = 0;
           if($coverFeeEnabled){
               $cover_fee = $total_amount + $credit_card_fee + $booster_platform_fee;

               $credit_card_fee = credit_card_fee($cover_fee);

               $booster_platform_fee = booster_club_chagre($cover_fee);

               $cover_fee =  $credit_card_fee + $booster_platform_fee;
           }
       }

       $total_amount += $cover_fee;

       $revenue = $total_amount-($tax + $booster_platform_fee + $credit_card_fee);

       $paymentIntent = null;
       if ($isCashCheck) {
           $gateway = Getway::where('name', 'cash')->first();
           if (!$gateway) {
               return redirect()->back()->with('error', 'Cash/Check payment gateway is not configured.');
           }
       } else {
           $gateway=Getway::where('status','!=',0)->where('namespace','=',\App\Lib\Stripe::class)->first();

           //Process Payment
           $gateway_data_info = json_decode($gateway->data);

           $booostr_stripe_account = $gateway_data_info->stripe_account_id;

           Stripe::setApiKey($gateway->test_mode == 1 ? $gateway_data_info->test_secret_key : $gateway_data_info->secret_key);

           $total_application_fee = $coverFeeEnabled
           ? ($cover_fee + $ticket_fee_total)
           : ($credit_card_fee + $booster_platform_fee + $ticket_fee_total);

           $club_receives = $total_amount - $total_application_fee;

           $nameParts = preg_split('/\s+/', trim($request->name), 2);

           Session::put('stripe_customer_data', [
               'first_name' => $nameParts[0] ?? '',
               'last_name'  => $nameParts[1] ?? '',
               'name'       => $request->name ?? '',
               'email'      => $request->email ?? '',
               'phone'      => $request->phone ?? '',
           ]);

           $credit_card_processing_method = Option::where('key', 'credit_card_processing_method')->first();
           $credit_card_processing_method = $credit_card_processing_method ? $credit_card_processing_method->value : 'manual';
           $captureMethod = ($credit_card_processing_method === 'auto') ? 'automatic' : 'manual';

           $paymentIntent = PaymentIntent::create([
               'amount' => round($total_amount * 100),
               'currency' => 'usd',
               'capture_method' => $captureMethod,
               // 'application_fee_amount' => round($cover_fee * 100),
               'application_fee_amount' => round($total_application_fee * 100),
               'transfer_data' => [
                   'destination' => $booostr_stripe_account,
               ],
               'metadata' => [
                   'credit_card_fee' => number_format($credit_card_fee, 2),
                   'booster_platform_fee' => number_format($booster_platform_fee, 2),
                   'total_fees' => number_format($total_application_fee, 2),
                   'club_receives' => number_format($club_receives, 2),
               ],
               'automatic_payment_methods' => ['enabled' => true],
           ]);
       }

       


        DB::beginTransaction();
        try {
          if (Auth::check() == false && !$request->has('guest')) {
    
        $user = User::firstOrNew(['email' => $request->email]);

        // create only if new
        if (!$user->id) {
            $user->name = $request->name;
            $user->email = $request->email;
            $user->phone = $request->phone;
            $user->role_id = 4;
            $user->password = \Hash::make($request->email);
        }
    
        // ✅ ALWAYS update meta (new + existing)
        $existingMeta = [];
        if (!empty($user->meta)) {
            $existingMeta = json_decode($user->meta, true) ?: [];
        }
    
        $existingMeta['wpuid'] = $request->wpuid ?? 0;
        $existingMeta['sms_consent'] = $sms_consent;

        $user->meta = json_encode($existingMeta);
        $user->save();
    
        Auth::loginUsingId($user->id);
        }
            $order = new Order;
            if (Auth::check() && Auth::user()->role_id == 4) {
                $order->user_id = Auth::id();
            }

            $couponcode = null;

            if(Session::has('couponDiscountCode')){
                $couponcode = Session::get('couponDiscountCode');
            }    


            $notify_driver = 'mail';

            $order->getway_id = $gateway->id;
            $order->status_id = 3;
            $order->tax = str_replace(',', '', Cart::tax());
            $order->discount = $total_discount;
            $order->coupon_code = $couponcode;
            $order->total = $total_amount;
            $order->order_method = $order_method ?? 'delivery';
            $order->notify_driver = $notify_driver;
            $order->transaction_id = $isCashCheck ? null : $paymentIntent->id;
            $order->payment_status = $isCashCheck ? 4 : 0;
            if ($isCashCheck) {
                $order->risk_level = 'normal';
            }
            $order->placed_at = tenant_now('Y-m-d H:i:s');
            $order->save();
            
            
             // ✅ Save pickup details if in-person pickup selected
             if ($request->shipping_method === 'inperson_pickup') {
                \App\Models\Ordermeta::updateOrCreate(
                    ['order_id' => $order->id, 'key' => 'inperson_pickup_details'],
                    ['value' => json_encode($pickup_details)]
                );
            }
            // $credit_card_processing_method = Option::where('key','credit_card_processing_method')->first();
            // $credit_card_processing_method = $credit_card_processing_method ? $credit_card_processing_method->value : 'manual';

            // if($credit_card_processing_method == 'auto' && $paymentresult['risk_level'] == 'normal'){
            
            //          $payment_data['transaction_id'] =  $order->transaction_id;
                         
            //             // dd($payment_data);
                         
            //          $paymentresult= $gateway->namespace::capture_payment($payment_data);
                     
            //     if($paymentresult['payment_status'] == 1){
            //        $order->payment_status =$paymentresult['payment_status'];
            //        $order->captured_at = Carbon::now()->setTimezone(config('app.timezone'));
            //        $order->save(); 
            //     }
            // } 


            if($couponcode != null){
                $coupon = Coupon::where('code',$couponcode)->first();
                $coupon->used_count += 1 ;
                $coupon->save();
            }


            $oder_items = [];
            $total_weight = 0;
            $priceids = [];
            $cartid = null;

            foreach (Cart::content() as $row) {
                $productKind = DB::table('termmetas')->where('term_id', $row->id)->where('key', 'product_kind')->value('value');
                $ticketFee = DB::table('termmetas')->where('term_id', $row->id)->where('key', 'ticket_fee')->value('value');
                $data['order_id'] = $order->id;
                $data['term_id'] = $row->id;
                $data['info'] = json_encode([
                    'sku' => $row->options->sku ?? '',
                    'options' => $row->options->options ?? [],
                    'product_kind' => $productKind ?? 'product',
                    'ticket_fee' => $ticketFee ?? 0,
                    'ticket_fee_total' => $productKind == 'event_ticket'
                        ? ((float) ($ticketFee ?: 0.75)) * (int) $row->qty
                        : 0,
                ]);

            //    if(isset($row->options->price_id)){
            //     array_push($priceids, ['order_id' => $order->id, 'price_id' => $row->options->price_id, 'qty' => $row->qty]);
            //    }

                if (!empty($row->options->price_id) && is_array($row->options->price_id)) {
                    foreach ($row->options->price_id as $pId) {
                        if (!empty($pId)) {
                            $priceids[] = ['order_id' => $order->id, 'price_id' => $pId, 'qty' => (int)$row->qty];
                        }
                    }
                } elseif (!empty($row->options->options) && is_iterable($row->options->options)) {
                    foreach ($row->options->options as $optionVal) {
                        $pId = is_object($optionVal) ? ($optionVal->id ?? null) : (is_array($optionVal) ? ($optionVal['id'] ?? ($optionVal['price_id'] ?? null)) : null);
                        if ($pId) {
                            $priceids[] = ['order_id' => $order->id, 'price_id' => $pId, 'qty' => (int)$row->qty];
                        }
                    }
                }

                $data['qty'] = $row->qty;
                $data['amount'] = $row->price;
                $total_weight += $row->weight;
                $oder_items[] = $data;
                $cartid = $row->instance;
            }

            $order->orderitems()->insert($oder_items);

            if ($request->order_method == 'table') {
                $order->ordertable()->attach($request->table);
            }
             if ($order_method === 'delivery' && !$hasOnlyEventTickets) {
                $delivery_info['address'] = $request->shipping['address'].' '. $request->shipping['city'].', '.$request->shipping['state'].', '.$request->shipping['country'];
                $delivery_info['post_code'] = $request->shipping['post_code'];
                $delivery_info['shipping_method'] = $request->shipping_method;
                $delivery_info['shipping_label'] = $shipping_method_label;
                $delivery_info['shipping_label'] = $shipping_method_label;
                $delivery_info['credit_card_fee'] = $credit_card_fee;
                $delivery_info['booster_platform_fee'] = $booster_platform_fee;
                $delivery_info['cover_fee'] = $cover_fee;

                $order->shipping()->create([
                    'location_id' => $request->location,
                    'shipping_price' => $shipping_price,
                    'lat' => $request->my_lat ?? null,
                    'long' => $request->my_long ?? null,
                    'weight' => $total_weight,
                    'info' => json_encode($delivery_info)
                ]);
            }

            $sessionCustomer = Session::get('customer_data', []);
            
            if (!empty($request->name) || !empty($request->email) || !empty($request->phone) || !empty($request->comment)) {
                $customer_info['name'] = $request->name;
                $customer_info['email'] = $request->email;
                $customer_info['phone'] = $request->phone;
                $customer_info['wpuid'] = $request->wpuid??0;
                $customer_info['note'] = $request->comment ?? "";
                $customer_info['billing'] = $request->billing ?? "";
                $shipping_info_data = $request->shipping ?? "";
                if (is_array($shipping_info_data)) {
                    if (empty($shipping_info_data['name']) || !empty($request->shipping_same_as_billing)) {
                        $shipping_info_data['name'] = $request->name ?? ($customer_info['name'] ?? '');
                    }
                }
                $customer_info['shipping'] = $shipping_info_data;
                $customer_info['credit_card_fee'] = $credit_card_fee;
                $customer_info['booster_platform_fee'] = $booster_platform_fee;
                $customer_info['cover_fee'] = $cover_fee;
                $customer_info['cart_id'] = $cartid;
                $customer_info['sms_consent'] = $sms_consent;
                $customer_info['ticket_fee_total'] = $ticket_fee_total;
                $customer_info['is_standalone'] = Session::get('is_standalone_checkout') ? 1 : 0;
                $customer_info['redirect_url'] = Session::get('is_standalone_checkout') ? url('/') : $redirect_url;
                if ($isCashCheck) {
                    $customer_info['payment_method_label'] = 'cash/check';
                }

                        
                 Session::put('stripe_customer_data', [
                        'name'  => $customer_info['name'],
                        'email' => $customer_info['email'],
                        'phone' => $customer_info['phone'],
                    ]);
                    
                 \App\Models\Ordermeta::updateOrCreate(
                    ['order_id' => $order->id, 'key' => 'orderinfo'],
                    ['value' => json_encode($customer_info)]
                );
                // $transcation_log = new Ordermeta;
                // $transcation_log->order_id = $order->id;
                // $transcation_log->key = 'transcation_log';
                // $transcation_log->value = json_encode($paymentresult['transaction_log']);
                // $transcation_log->save();
    
                // $order->orderlasttrans()->create([
                //     'key' => 'last_transcation_log',
                //     'value' => json_encode($paymentresult['transaction_log'])
                // ]);
            }

            if (count($priceids) !== 0) {
                $order->orderstockitems()->insert($priceids);
            }


          
            DB::commit();

            // dd($order->id,'sync_order_to_financial_manager');

            trigger_product_sales_crm_sync_after_order($order->id);
            sync_order_to_financial_manager($order->id);
            
            $club_info = tenant_club_info();
            
             $name = explode(' ',$request->name);

            $contact_manager_data = [
                'first_name' => $name[0],
                'last_name' => $name[1]??'',
                'user_id' =>  $request->wpuid ??0,
                'phone_number' => $request->phone,					
                'booster_name' => $name[0],
                'country' =>   $request->billing['country'],									
                'address_1' => $request->billing['address'],
                'address_2' =>  '',
                'city' => $request->billing['city'],
                'state' =>  $request->billing['state'],
                'zip' =>  $request->billing['post_code'],													
                'email' =>  $request->email,                   
                'booster_id' =>Tenant('club_id'),
                'booster_level_id' => 1,
                'customer_tag' => 'online store customer',
                'addedsource' => 'storetool',
                'opt_in_tools' => $sms_consent,
            ];	
            
           
            $subtotal = 0;
            
            foreach ($order->orderitems ?? [] as $row){
                $subtotal += $row->amount*$row->qty;
            }

           $user_recipt = [
                'contact_mgr_data'=>$contact_manager_data,
                'receipts_date'=>Carbon::now()->setTimezone(config('app.timezone')),
                'receipt_title'=>$request->name,
                'receipent_org'=>$club_info['club_name'].' Store',
                'category'=>'ecommerce',
                'user_id' =>  $request->wpuid ??0,
                'amount'=>$order->total,
                'revenue'=>$revenue,
                'club_id' =>Tenant('club_id'),
                'recurring'=>'one-time',
                'camp_id'=>$order->invoice_no,
                'order_total'=>$order->total,
                'order_subtotal'=>$subtotal,
            ];

        //   $recipt =  $this->send_order_recipt($user_recipt);

        //     \App\Lib\Helper\Ordernotification::makeNotifyToAdmin($order);
        //     \App\Lib\NotifyToUser::sendEmail($order, $request->email, 'user');

            $prices=Orderstock::where('order_id',$order->id)->whereHas('price')->with('price')->get();

            foreach ($prices as $key => $row) {
                $current_stock=$row->price->qty;
                $order_stock=$row->qty;

                if ($order_stock >= $current_stock) {
                    $new_stock=0;
                    $stock_status=0;
                }else{
                    $new_stock=$current_stock-$order_stock;
                    $stock_status=1;
                }

                $price_row=Price::find($row->price_id);
                if (!empty($price_row) && $price_row->stock_manage ) {
                    $price_row->qty=$new_stock;
                    $price_row->stock_status=$stock_status;
                    $price_row->save();
                }
               // array_push($deletable_ids,$row->id);
            }

            if(Session::has('cart') && $cartid != null){

                $this->syncFormData($cartid,$order->id);

                Cart::destroy($cartid);
            }

            $parts = parse_url($redirect_url);

            if (isset($parts['scheme'], $parts['host'], $parts['path'])) {
                $redirect_url = $parts['scheme'] . '://' . $parts['host'] . $parts['path'];
            }

            if(Session::has('couponDiscount')){
                Session::forget('couponDiscount');
            }

            if(str_contains($redirect_url, 'login-customizer')){
               $redirect_url = str_replace('login-customizer', 'listing/'.tenant('id'), $redirect_url);
            }


          //  return redirect()->away($redirect_url . '/?tab=thankyou&club_id='.Tenant('club_id').'&invoice_id='.$order->invoice_no.'&type=success&message=Thanks for your purchase. Your order number is ' . $order->invoice_no);

            if ($isCashCheck) {
                try {
                    \App\Lib\Helper\Ordernotification::makeNotifyToAdmin($order);
                    $customerEmail = trim((string) ($request->email ?? ''));
                    if ($customerEmail !== '') {
                        \App\Lib\NotifyToUser::sendEmail($order, $customerEmail, 'user');
                    }
                } catch (\Throwable $mailEx) {
                    \Log::error('Cash/Check checkout email error: ' . $mailEx->getMessage());
                }

                if (!empty($customer_info['is_standalone'])) {
                    Session::put('invoice_no', $order->invoice_no);
                    Cart::destroy('default');
                    return redirect('/thanks?invoice_id=' . $order->invoice_no);
                }

                return redirect()->away($redirect_url . '/?tab=thankyou&club_id=' . Tenant('club_id') . '&invoice_id=' . $order->invoice_no . '&type=success&message=Thanks for your purchase. Your order number is ' . $order->invoice_no);
            }

            return redirect()->route('checkout.payment', $order->invoice_no);

        } catch (\Throwable) {
            DB::rollback();

        // dd($th);die;
          
            return redirect()->away($redirect_url . '/?type=error&message=Oops something wrong while saving order data');
        }
        return redirect()->away($redirect_url);

    }
    
    
    public function paymentPage($order_id)
    {

        $order = Order::with(['ordermeta', 'orderitems', 'shippingwithinfo'])->findOrFail($order_id);

        $gateway = Getway::where('status','!=',0)->where('namespace',\App\Lib\Stripe::class)->first();
        $gateway_data = json_decode($gateway->data);
        
        $publishable_key = $gateway->test_mode ? $gateway_data->test_publishable_key : $gateway_data->publishable_key;

        $meta = json_decode($order->ordermeta->value, true);

        if (!empty($meta['is_standalone'])) {
            Session::put('is_standalone_checkout', true);
            Session::put('redirect_url', url('/'));
        } elseif (!empty($meta['redirect_url'])) {
            Session::forget('is_standalone_checkout');
            Session::put('redirect_url', $meta['redirect_url']);
        }
        
       $stripe_customer = Session::get('stripe_customer_data', []);


        $stripe_customer = [
            'name'  => $stripe_customer['name']  ?? $meta['name']  ?? '',
            'email' => $stripe_customer['email'] ?? $meta['email'] ?? '',
            'phone' => $stripe_customer['phone'] ?? $meta['phone'] ?? '',
        ];
       
        $client_secret = null;
        
        Stripe::setApiKey($gateway->test_mode ? $gateway_data->test_secret_key : $gateway_data->secret_key);
         
        if($order->transaction_id){
            
         $paymentIntent = PaymentIntent::retrieve($order->transaction_id);
        
          if($paymentIntent->status !== 'succeeded'){
            $client_secret = $paymentIntent->client_secret;
          }
          
        }
        

        // Shipping info
        $shipping = $meta['shipping'] ?? [];
        
        // Fees (from your JSON)
        $credit_card_fee = $meta['credit_card_fee'] ?? 0;
        $booster_platform_fee = $meta['booster_platform_fee'] ?? 0;
        $cover_fee = $meta['cover_fee'] ?? 0;
        
        // Delivery fee (you might store it somewhere else or calculate)
        // $delivery_fee = $order->total - $order->orderitems->sum('amount') - $cover_fee; 
        $delivery_fee = $order->shippingwithinfo->shipping_price ?? 0;
        
        $hasEventTicket = false;

        foreach ($order->orderitems as $item) {
        
            $info = json_decode($item->info ?? '{}', true);
        
            if (($info['product_kind'] ?? '') === 'event_ticket') {
                $hasEventTicket = true;
                break;
            }
        }
        
        if ($hasEventTicket) {
            $delivery_fee = 0;
        }
        
        // Subtotal
        $subtotal = 0;
        $ticket_fee_total = 0;
        
        foreach ($order->orderitems as $item) {
        
            $info = json_decode($item->info ?? '{}', true);
        
            $subtotal += ((float)$item->amount * (int)$item->qty);
        
            $ticket_fee_total += (float)($info['ticket_fee_total'] ?? 0);
        }
        
        $discount = (float)($order->discount ?? 0);
        $tax = (float)($order->tax ?? 0);
        
$base_total = $subtotal
    + $ticket_fee_total
    - $discount
    + $tax
    + $delivery_fee;
            
        $credit_card_fee = (float)($meta['credit_card_fee'] ?? 0);
        $booster_platform_fee = (float)($meta['booster_platform_fee'] ?? 0);
        $cover_fee = (float)($meta['cover_fee'] ?? 0);
        
        $total = $base_total + $cover_fee;
        // $ticket_fee_total = $meta['ticket_fee_total'] ?? 0;

        return view('store.checkout.payment', ['order' => $order, 'subtotal' => $subtotal, 'discount' => $discount, 'tax' => $tax, 'delivery_fee' => $delivery_fee, 'cover_fee' => $cover_fee, 'total' => $total, 'client_secret' => $client_secret, 'publishable_key' => $publishable_key, 'stripe_customer' => $stripe_customer, 'ticket_fee_total' => $ticket_fee_total]);

    }

private function sendEventTickets($order, $email)
{
    try {
        foreach ($order->orderitems as $item) {

            $info = json_decode($item->info ?? '{}', true);

            if (($info['product_kind'] ?? '') !== 'event_ticket') {
                continue;
            }

            $tickets = [];

$orderInfo = optional($order->ordermeta)->value
    ? json_decode($order->ordermeta->value, true)
    : [];

// ✅ Fetch once (optimized)
$termMeta = DB::table('termmetas')
    ->where('term_id', $item->term_id)
    ->whereIn('key', ['ticket_sale_start', 'ticket_sale_end'])
    ->pluck('value', 'key');

$eventStart = $termMeta['ticket_sale_start'] ?? null;
$eventEnd   = $termMeta['ticket_sale_end'] ?? null;

// ✅ Fetch logo once
$clubLogo = tenant_club_logo();

Log::info('Ticket QR Club Logo', ['logo' => $clubLogo]);

for ($i = 1; $i <= (int) $item->qty; $i++) {

    $ticketUuid = Str::uuid()->toString();

    EventTicket::create([
        'ticket_uuid' => $ticketUuid,
        'order_id' => $order->id,
        'order_item_id' => $item->id ?? null,
        'term_id' => $item->term_id ?? null,
        'attendee_name' => $orderInfo['name'] ?? null,
        'attendee_email' => $email,
        'attendee_phone' => $orderInfo['phone'] ?? null,
        'event_name' => $item->term->title ?? 'Event Ticket',

        'event_start_at' => $eventStart ? date('Y-m-d H:i:s', strtotime($eventStart)) : null,
        'event_end_at'   => $eventEnd ? date('Y-m-d H:i:s', strtotime($eventEnd)) : null,

        'event_date' => $eventStart ? date('Y-m-d', strtotime($eventStart)) : null,
        'event_time' => $eventStart ? date('h:i A', strtotime($eventStart)) : null,

        'event_location' => null,
        'status' => 'active',
    ]);

    $scanUrl = url('/ticket/scan/' . $ticketUuid);
    $qrPng = ticket_email_qr_png_base64($scanUrl, $clubLogo);
    ticket_email_qr_save_file($ticketUuid, $qrPng);

    $tickets[] = [
        'ticketUuid' => $ticketUuid,
        'qrPng' => $qrPng,
        'qrImageUrl' => ticket_email_qr_public_url($ticketUuid),
    ];
}

            $clubInfo = tenant_club_info();
            $clubName = $clubInfo['club_name'] ?? 'Club';
            $clubLogo = tenant_club_logo();
          
            $clubEmail = $clubInfo['email']
                ?? $clubInfo['club_email']
                ?? $clubInfo['default_email']
                ?? $clubInfo['contact_email']
                ?? '';
               Log::info('Club Email Debug', [
                    'clubInfo' => $clubInfo,
                    'clubEmail' => $clubEmail,
                ]);

            $mailViewData = [
                'order' => $order,
                'item' => $item,
                'tickets' => $tickets,
                'clubName' => $clubName,
                'clubLogo' => $clubLogo,
                'clubEmail' => $clubEmail,
                'qrEmbedSrc' => [],
            ];

            Mail::send(
                'email.event-ticket-template',
                $mailViewData,
                function ($message) use ($email, $item, $clubName, &$mailViewData, $tickets) {
                    $ticketTitle = $item->term->title ?? 'Event';

                    $message->to($email)
                        ->subject('Your ' . $clubName . ' - ' . $ticketTitle . ' Tickets are inside');

                    if (function_exists('apply_store_receipt_mail_identity')) {
                        apply_store_receipt_mail_identity($message);
                    }

                    foreach ($tickets as $index => $ticket) {
                        if (empty($ticket['qrPng'])) {
                            continue;
                        }

                        $pngBinary = base64_decode($ticket['qrPng'], true);
                        if ($pngBinary === false || $pngBinary === '') {
                            continue;
                        }

                        $mailViewData['qrEmbedSrc'][$ticket['ticketUuid']] = $message->embedData(
                            $pngBinary,
                            'ticket-qr-' . $index . '.png',
                            'image/png'
                        );
                    }
                }
            );
        }

        return true;

    } catch (\Throwable $e) {
        Log::error('Event ticket mail failed', [
            'email' => $email,
            'order_id' => $order->id ?? null,
            'message' => $e->getMessage(),
        ]);

        return false;
    }
}

    public function processPayment(Request $request, $order_id)
    {
        
     $redirect_url=Session::has('redirect_url')?Session::get('redirect_url'):'https://www.boostr.co';

        try {
            
            $order = Order::with('orderstatus','orderitems','getway','user','shippingwithinfo','ordermeta','getway','schedule')->findOrFail($order_id);
            
             $gateway = Getway::where('status','!=',0)->where('namespace',\App\Lib\Stripe::class)->first();
             $gateway_data = json_decode($gateway->data);
             
         $publishable_key = $gateway->test_mode ? $gateway_data->test_publishable_key : $gateway_data->publishable_key;
         Stripe::setApiKey($gateway->test_mode ? $gateway_data->test_secret_key : $gateway_data->secret_key);
        
                $ordermeta=json_decode($order->ordermeta->value ?? '',true);
                if (!empty($ordermeta['redirect_url'])) {
                    $redirect_url = $ordermeta['redirect_url'];
                }

        if($order->transaction_id){
            
            $paymentIntent = PaymentIntent::retrieve($order->transaction_id);
            
             $riskLevel = 'not_assessed';
             
            // dd($paymentIntent);
             
             if ($paymentIntent->latest_charge) {
                 
                $charge = Charge::retrieve([
                    'id' => $paymentIntent->latest_charge,
                    'expand' => ['outcome', 'balance_transaction'],
                ]);
        
                $riskLevel = $charge->outcome->risk_level ?? 'N/A';
            }
            
             
                $credit_card_processing_method = Option::where('key','credit_card_processing_method')->first();
                $credit_card_processing_method = $credit_card_processing_method ? $credit_card_processing_method->value : 'manual';
    
                if($credit_card_processing_method == 'auto' && $riskLevel == 'normal' && $paymentIntent->status === 'requires_capture'){
                
                            // dd($payment_data);
                     $captured = $paymentIntent->capture();
                     
                    if($captured->status === 'succeeded'){
                       $order->payment_status =1;
                       $order->risk_level = $riskLevel;
                       $order->captured_at = tenant_now('Y-m-d H:i:s');
                       $order->save(); 
                    }
                    
                }else if($paymentIntent->status === 'requires_capture'){
                   $order->payment_status =4;
                   $order->risk_level = $riskLevel;
                   $order->captured_at = tenant_now('Y-m-d H:i:s');
                   $order->save();  
                }else if($paymentIntent->status === 'succeeded'){
                   $order->payment_status =1;
                   $order->risk_level = $riskLevel;
                   $order->captured_at = tenant_now('Y-m-d H:i:s');
                   $order->save();  
                }
                
                
            
            //   if($paymentIntent->status !== 'succeeded'){
            //     $client_secret = $paymentIntent->client_secret;
            //   }
        }
    
        $paymentIntent = PaymentIntent::retrieve(['id' => $order->transaction_id,'expand' => ['charges.data.outcome', 'charges.data.review']]);

        if($paymentIntent->status === 'succeeded' || $paymentIntent->status === 'requires_capture' ){
          
          
          if(isset($ordermeta['email']) && $ordermeta['cart_id'] !== '' ){

                $this->syncFormData($ordermeta['cart_id'],$order->id);

            }  
           //  dd($order);

            // Manual-capture (Authorized) orders: skip user-recipt until seller captures on /seller/order.
            \Log::info("order->payment_status", ['payment_status' => $order->payment_status]);
            if ((int) $order->payment_status === 1) {
                // Real-time Financial Manager sync for captured order
                try {
                    $paymentIntentIdForSync = $order->payment_intent_id
                        ?: get_order_payment_intent_id($order)
                        ?: ($order->transaction_id ?? null);

                    sync_order_to_financial_manager($order->id, 'capture', $paymentIntentIdForSync);
                    \Log::info('Real-time Financial Manager sync triggered from processPayment', [
                        'order_id' => $order->id,
                        'invoice_no' => $order->invoice_no,
                        'payment_intent_id' => $paymentIntentIdForSync,
                    ]);
                } catch (\Throwable $e) {
                    \Log::error('Real-time Financial Manager sync error in processPayment', [
                        'order_id' => $order->id,
                        'error' => $e->getMessage(),
                    ]);
                }

                // Real-time Contact Manager user-recipt sync
                try {
                    $reciptdata = $this->order_recipt_data($order_id);
                    $recipt =  $this->send_order_recipt($reciptdata);
                    \Log::info('Contact Manager user-recipt sync triggered from processPayment', [
                        'order_id' => $order->id,
                        'invoice_no' => $order->invoice_no,
                        'response' => $recipt,
                    ]);
                } catch (\Throwable $e) {
                    \Log::error('Contact Manager user-recipt sync error in processPayment', [
                        'order_id' => $order->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            \App\Lib\Helper\Ordernotification::makeNotifyToAdmin($order);
            
            $customerEmail = trim((string) ($ordermeta['email'] ?? optional($order->user)->email ?? ''));

            if ((int) $order->payment_status === 1) {
                if ($customerEmail !== '') {
                    \App\Lib\NotifyToUser::sendEmail($order, $customerEmail, 'user');
                }
            
                $order->load('orderitems.term');

                if ($customerEmail !== '') {
                    $this->sendEventTickets($order, $customerEmail);
                }
            } elseif ((int) $order->payment_status === 4) {
                // Placed but manual-capture required: send "Order Received" email to user
                if ($customerEmail !== '') {
                    \App\Lib\NotifyToUser::sendEmail($order, $customerEmail, 'user');
                }
            }

        }
    
    
        $parts = parse_url($redirect_url);
        
        if (isset($parts['scheme'], $parts['host'], $parts['path'])) {
        	$redirect_url = $parts['scheme'] . '://' . $parts['host'] . $parts['path'];
        }
        
        if(str_contains($redirect_url, 'login-customizer')){
           $redirect_url = str_replace('login-customizer', 'listing/'.tenant('id'), $redirect_url);
        }
        
        
        $redirect_host = parse_url($redirect_url, PHP_URL_HOST);
        $isStandalone = array_key_exists('is_standalone', $ordermeta ?? [])
            ? !empty($ordermeta['is_standalone'])
            : (Session::get('is_standalone_checkout')
                || empty($redirect_url)
                || $redirect_url == '/'
                || $redirect_url == url('/')
                || $redirect_host === request()->getHost());

        if ($isStandalone) {
            Session::put('invoice_no', $order->invoice_no);
            Cart::destroy('default');
            return redirect('/thanks?invoice_id=' . $order->invoice_no);
        }

        return redirect()->away($redirect_url . '/?tab=thankyou&club_id='.Tenant('club_id').'&invoice_id='.$order->invoice_no.'&type=success&message=Thanks for your purchase. Your order number is ' . $order->invoice_no);
    
        } catch (\Throwable $e) {
            \Log::error('Payment processing error: ' . $e->getMessage());

            $redirect_host = parse_url($redirect_url, PHP_URL_HOST);
            $isStandalone = array_key_exists('is_standalone', $ordermeta ?? [])
                ? !empty($ordermeta['is_standalone'])
                : (Session::get('is_standalone_checkout')
                    || empty($redirect_url)
                    || $redirect_url == '/'
                    || $redirect_url == url('/')
                    || $redirect_host === request()->getHost());

            if ($isStandalone) {
                return redirect()->route('checkout.payment', $order_id)->with('error', 'Payment failed: ' . $e->getMessage());
            }

            return redirect()->away($redirect_url . '/?type=error&message=Oops something went wrong with payment');
        }
    }
    
    
    public function order_recipt_data($order_id){
        
      $order = Order::with('orderstatus','orderlasttrans','orderitems','getway','user','shippingwithinfo','ordermeta','getway','schedule')->findOrFail($order_id);
        
        $order_date = Carbon::parse($order->created_at)->format('Y-m-d');
        $qty = !empty($order->orderitems[0]['qty']) ? $order->orderitems[0]['qty'] : 1;
        $product_amount = !empty($order->orderitems[0]['amount']) ? $order->orderitems[0]['amount'] : 0;
        $sub_total = $product_amount*$qty;
        $sales_tax = $order->tax;
        $order_total = $order->total;

        $ordermeta = json_decode($order->ordermeta->value ?? '', true) ?: [];
        
        $name = explode(' ', $ordermeta['name'] ?? '');
        
        $club_info = tenant_club_info();
        
        $shippingPrice = $order->shippingwithinfo['shipping_price']??0;
        $jsonString = $order->shippingwithinfo->info ?? null;
        
        
        // Decode the JSON string into a PHP array
        $shipping_data = json_decode($jsonString, true) ?: [];

        $credit_card_fee = $shipping_data['credit_card_fee'] ?? 0;
        $booster_platform_fee = $shipping_data['booster_platform_fee'] ??0;
        $processing_fees = $credit_card_fee+$booster_platform_fee;

        $revenue = $order_total-($sales_tax+$processing_fees);
       
       $sub_total = $revenue - $shippingPrice;
       
               $contact_manager_data = [
									'first_name' => $name[0] ?? '',
									'last_name' => $name[1] ?? '',
									'user_id' =>  $ordermeta['wpuid'] ?? 0,
									'phone_number' => $ordermeta['phone'] ?? '',					
									'booster_name' => $name[0] ?? '',
									'country' =>   $ordermeta['billing']['country'] ?? '',									
									'address_1' => $ordermeta['billing']['address'] ?? '',
									'address_2' =>  '',
									'city' => $ordermeta['billing']['city'] ?? '',
									'state' =>  $ordermeta['billing']['state'] ?? '',
									'zip' =>  $ordermeta['billing']['post_code'] ?? '',													
									'email' =>  $ordermeta['email'] ?? '',                   
									'booster_id' =>Tenant('club_id'),
									'booster_level_id' => 1,
									'contact_tags' => '',
                                    'customer_tag' => 'online store customer',
                                    'addedsource' => 'storetool',
                                    'opt_in_tools' => $ordermeta['sms_consent'] ?? 0,
								];
								
								
			$user_recipt = [
                'contact_mgr_data'=>$contact_manager_data,
                // 'opt_in_tools' => (int) ($ordermeta['sms_consent'] ?? 0),
                'receipts_date'=>Carbon::now()->setTimezone(config('app.timezone')),
                'receipt_title'=>$ordermeta['name'],
                'receipent_org'=>$club_info['club_name'].' Store',
                'category'=>'ecommerce',
                'user_id' =>  $ordermeta['wpuid']??0,
                'amount'=>$order_total,
                'revenue'=>$revenue,
                'club_id' =>Tenant('club_id'),
                'recurring'=>'one-time',
                'camp_id'=>$order->invoice_no,
                'order_total'=>$order->total,
                'order_subtotal'=>$sub_total,
            ];				
								
								
			return $user_recipt;					
      
    }
    
    

    public function paymentSuccess(Request $request)
    {
        $paymentIntentId = $request->query('payment_intent');
        $status = $request->query('redirect_status');

        if ($status === 'succeeded') {
            return view('store.checkout.payment_success', [
                'paymentIntentId' => $paymentIntentId,
            ]);
        }

        return redirect()->with('error', 'Payment failed or canceled.');
    }



    public function makeOrder(Request $request)
    {

        $redirect_url=Session::has('redirect_url')?Session::get('redirect_url'):'https://www.boostr.co';

        if(Cart::content()->isEmpty()){
            return redirect()->away($redirect_url.'/?type=error&message=Oops Your cart is empty');
        }

       $request->validate([
            'name' => 'required|max:50',
            'email' => 'required|email|max:50',
            'phone' => 'required|max:20',
            'shipping_method' => 'required',
            'stripeToken' => 'required',
       ]);
       $order_method='delivery';
       $notify_driver='mail';
       $order_settings=get_option('order_settings',true);

       // add discount
        $subtotal = Cart::subtotal();
     
        $shipping_price = 0;
        
        $pickup_details = [];
        $allow_inperson_pickup = 0;
        
        $inperson_pickup = Option::where('key', 'inperson_pickup_details')->first();
        if ($inperson_pickup && !empty($inperson_pickup->value)) {
            $pickup_details = json_decode($inperson_pickup->value, true) ?? [];
            $allow_inperson_pickup = (int)($pickup_details['enabled'] ?? 0);
        }
        
        if (!empty($request->shipping_method)) {
            
        // ✅ In-Person Pickup selected
        if ($request->shipping_method === 'inperson_pickup' && $allow_inperson_pickup === 1) {
            $shipping_price = 0;
            $shipping_method_label = 'In-Person Pick Up';
            $order_method = 'pickup';   // important
        }
        // ✅ Free shipping
        else if ($request->shipping_method === 'free_shipping') {
            $shipping_price = 0;
            $shipping_method_label = 'Free Shipping';
            $order_method = 'delivery';
        }
        // ✅ Digital delivery
        else if ($request->shipping_method === 'digital_delivery') {
            $shipping_price = 0;
            $shipping_method_label = 'Digital Delivery';
            $order_method = 'digital';
        }
        // ✅ Normal delivery shipping methods
        else {
            $order_method = 'delivery';

            $shippingDetails = json_decode(Option::where('key','shipping_method')->first()->value,true);

            if ($shippingDetails['method_type'] == 'per_item') {
                $shipping_price = $shippingDetails['base_pricing'] + Cart::count() * $shippingDetails['pricing'];
                $shipping_method_label = $shippingDetails['label'];

            } else if ($shippingDetails['method_type'] == 'weight_based') {
                $shipping_price = $shippingDetails['base_pricing'] + Cart::weight() * $shippingDetails['pricing'];
                $shipping_method_label = $shippingDetails['label'];

            } else if ($shippingDetails['method_type'] == 'flat_rate') {
                if (is_array($shippingDetails['pricing'])) {
                    foreach ($shippingDetails['pricing'] as $index) {
                        $from = (float)($index['from'] ?? 0);
                        $to   = ((float)($index['to'] ?? 0) > 0) ? (float)$index['to'] : PHP_INT_MAX;

                        if ($subtotal > $from && $subtotal <= $to) {
                            $shipping_price = (float)$index['price'];
                            $shipping_method_label = $shippingDetails['label'];
                        }
                    }
                }
            }
        }

        } else {
            $order_method = 'delivery';
        }
        
        if ($hasOnlyEventTickets) {
            $shipping_price = 0;
            $shipping_method_label = 'Digital Delivery';
            $order_method = 'digital';
        }

        
        // if (Session::has('couponDiscount')) {
        //     $sessionDiscountArr = Session::get('couponDiscount');
        //     $total_amount = number_format($sessionDiscountArr['totalDiscount'],2);

        // } else {
        //     // $subtotal = Cart::subtotal();
        //     $total_amount=str_replace(',','',Cart::total());
        // }

        
       $subtotal = Cart::subtotal();
       $total_amount=str_replace(',','',Cart::total());
       $tax = Cart::tax();


       $total_discount=str_replace(',','',Cart::discount());

       $total_amount += $shipping_price;

       $credit_card_fee = credit_card_fee($total_amount);

       $booster_platform_fee = booster_club_chagre($total_amount);

       //$total_amount = $total_amount+$credit_card_fee + $booster_platform_fee;

      


       $cover_fee = 0;
       if($request->cover_fee_checkbox){
        $cover_fee = $total_amount + $credit_card_fee + $booster_platform_fee;
            
        $credit_card_fee = credit_card_fee($cover_fee);

        $booster_platform_fee = booster_club_chagre($cover_fee);

        $cover_fee =  $credit_card_fee + $booster_platform_fee;  
        
       }

       $total_amount += $cover_fee;

       $revenue = $total_amount-($tax + $booster_platform_fee + $credit_card_fee);

       $gateway=Getway::where('status','!=',0)->where('namespace','=',\App\Lib\Stripe::class)->first();
       //Process Payment
        $gateway_data_info = json_decode($gateway->data);
        $payment_data['currency']   = strtoupper($gateway->currency_name) ?? 'USD';
        $payment_data['email']      = $request->email;
        $payment_data['name']       = $request->name;
        $payment_data['phone']      = $request->phone;
        $payment_data['billName']   = 'Boostr Sale';
        $payment_data['amount']     = $total_amount;
        $payment_data['application_fee_amount']  = $booster_platform_fee;
        $payment_data['credit_card_fee']  = $credit_card_fee;
        $payment_data['test_mode']  = $gateway->test_mode;
        $payment_data['charge']     = $gateway->charge ?? 0;
        $payment_data['pay_amount'] =  str_replace(',','',number_format($total_amount*$gateway->rate+$gateway->charge ?? 0,2));
        $payment_data['getway_id']  = $gateway->id;
        $payment_data['stripeToken']=$request->stripeToken;
        if (!empty($gateway->data)) {
            foreach (json_decode($gateway->data ?? '') ?? [] as $key => $info) {
                $payment_data[$key] = $info;
            };
        }

       $paymentresult= $gateway->namespace::charge_payment($payment_data);
      //$paymentresult= ['payment_status'=>4,'payment_id'=>'sffsdf43534'];

        if($paymentresult['payment_status'] != 4){
            return redirect()->back()->with(["error"=>"Sorry, we couldnt charge your card, please try another card"]);
        }

        DB::beginTransaction();
        try {
            if (Auth::check() == false && !$request->has('guest')) {
                $user = User::firstOrNew(['email' => $request->email]);
                if (!$user->id) {
                    $user->name = $request->name;
                    $user->email = $request->email;
                    $user->phone = $request->phone;
                    $user->role_id = 4;
                    $user->meta = json_encode(['wpuid'=>$request->wpuid]);
                    $user->password = \Hash::make($request->email);
                    $user->save();
                }
                Auth::loginUsingId($user->id);
            }
            $order = new Order;

            if (Auth::check() && Auth::user()->role_id == 4) {
                $order->user_id = Auth::id();
            }

            $couponcode = null;

            if(Session::has('couponDiscountCode')){
                $couponcode = Session::get('couponDiscountCode');
            }    


            $notify_driver = 'mail';

            $order->getway_id = $gateway->id;
            $order->status_id = 3;
            $order->tax = str_replace(',', '', Cart::tax());
            $order->discount = $total_discount;
            $order->coupon_code = $couponcode;
            $order->total = $total_amount;
            $order->order_method = $order_method ?? 'delivery';
            $order->notify_driver = $notify_driver;
            $order->transaction_id = $paymentresult['payment_id'];
            $order->payment_status =$paymentresult['payment_status'];
            $order->risk_level = $paymentresult['risk_level'];
            $order->placed_at = tenant_now('Y-m-d H:i:s');
            $order->save();

             // ✅ Save pickup details if in-person pickup selected
             if ($request->shipping_method === 'inperson_pickup') {
                \App\Models\Ordermeta::updateOrCreate(
                    ['order_id' => $order->id, 'key' => 'inperson_pickup_details'],
                    ['value' => json_encode($pickup_details)]
                );
            }
            
            $credit_card_processing_method = Option::where('key','credit_card_processing_method')->first();
            $credit_card_processing_method = $credit_card_processing_method ? $credit_card_processing_method->value : 'manual';

            if($credit_card_processing_method == 'auto' && $paymentresult['risk_level'] == 'normal'){
            
                     $payment_data['transaction_id'] =  $order->transaction_id;
                         
                        // dd($payment_data);
                         
                     $paymentresult= $gateway->namespace::capture_payment($payment_data);
                     
                if($paymentresult['payment_status'] == 1){
                   $order->payment_status =$paymentresult['payment_status'];
                   $order->captured_at = tenant_now('Y-m-d H:i:s');
                   $order->save(); 
                }
            } 


            if($couponcode != null){
                $coupon = Coupon::where('code',$couponcode)->first();
                $coupon->used_count += 1 ;
                $coupon->save();
            }


            $oder_items = [];
            $total_weight = 0;
            $priceids = [];
            $cartid = null;

            foreach (Cart::content() as $row) {

                $data['order_id'] = $order->id;
                $data['term_id'] = $row->id;
                $data['info'] = json_encode([
                    'sku' => $row->options->sku ?? '',
                    'options' => $row->options->options ?? []
                ]);

            //    if(isset($row->options->price_id)){
            //     array_push($priceids, ['order_id' => $order->id, 'price_id' => $row->options->price_id, 'qty' => $row->qty]);
            //    }

                if (!empty($row->options->price_id) && is_array($row->options->price_id)) {
                    foreach ($row->options->price_id as $pId) {
                        if (!empty($pId)) {
                            $priceids[] = ['order_id' => $order->id, 'price_id' => $pId, 'qty' => (int)$row->qty];
                        }
                    }
                } elseif (!empty($row->options->options) && is_iterable($row->options->options)) {
                    foreach ($row->options->options as $optionVal) {
                        $pId = is_object($optionVal) ? ($optionVal->id ?? null) : (is_array($optionVal) ? ($optionVal['id'] ?? ($optionVal['price_id'] ?? null)) : null);
                        if ($pId) {
                            $priceids[] = ['order_id' => $order->id, 'price_id' => $pId, 'qty' => (int)$row->qty];
                        }
                    }
                }

                $data['qty'] = $row->qty;
                $data['amount'] = $row->price;
                $total_weight += $row->weight;
                $oder_items[] = $data;
                $cartid = $row->instance;
            }

            $order->orderitems()->insert($oder_items);

            if ($request->order_method == 'table') {
                $order->ordertable()->attach($request->table);
            }
            if ($order_method === 'delivery') {
                $delivery_info['address'] = $request->shipping['address'].' '. $request->shipping['city'].', '.$request->shipping['state'].', '.$request->shipping['country'];
                $delivery_info['post_code'] = $request->shipping['post_code'];
                $delivery_info['shipping_method'] = $request->shipping_method;
                $delivery_info['shipping_label'] = $shipping_method_label;
                $delivery_info['shipping_label'] = $shipping_method_label;
                $delivery_info['credit_card_fee'] = $credit_card_fee;
                $delivery_info['booster_platform_fee'] = $booster_platform_fee;
                $delivery_info['cover_fee'] = $cover_fee;

                $order->shipping()->create([
                    'location_id' => $request->location,
                    'shipping_price' => $shipping_price,
                    'lat' => $request->my_lat ?? null,
                    'long' => $request->my_long ?? null,
                    'weight' => $total_weight,
                    'info' => json_encode($delivery_info)
                ]);
            }

            if (!empty($request->name) || !empty($request->email) || !empty($request->phone) || !empty($request->comment)) {
                $customer_info['name'] = $request->name;
                $customer_info['email'] = $request->email;
                $customer_info['phone'] = $request->phone;
                $customer_info['wpuid'] = $request->wpuid??0;
                $customer_info['note'] = $request->comment ?? "";
                $customer_info['billing'] = $request->billing ?? "";
                $shipping_info_data = $request->shipping ?? "";
                if (is_array($shipping_info_data)) {
                    if (empty($shipping_info_data['name']) || !empty($request->shipping_same_as_billing)) {
                        $shipping_info_data['name'] = $request->name ?? ($customer_info['name'] ?? '');
                    }
                }
                $customer_info['shipping'] = $shipping_info_data;
                $customer_info['credit_card_fee'] = $credit_card_fee;
                $customer_info['booster_platform_fee'] = $booster_platform_fee;
                $customer_info['cover_fee'] = $cover_fee;

                \App\Models\Ordermeta::updateOrCreate(
                    ['order_id' => $order->id, 'key' => 'orderinfo'],
                    ['value' => json_encode($customer_info)]
                );

                $transcation_log = new Ordermeta;
                $transcation_log->order_id = $order->id;
                $transcation_log->key = 'transcation_log';
                $transcation_log->value = json_encode($paymentresult['transaction_log']);
                $transcation_log->save();
    
                $order->orderlasttrans()->create([
                    'key' => 'last_transcation_log',
                    'value' => json_encode($paymentresult['transaction_log'])
                ]);
            }

            if (count($priceids) !== 0) {
                $order->orderstockitems()->insert($priceids);
            }


          
            DB::commit();

            trigger_product_sales_crm_sync_after_order($order->id);
            sync_order_to_financial_manager($order->id);
            
            $club_info = tenant_club_info();

           $name = explode(' ',$request->name);

            $contact_manager_data = [
                'first_name' => $name[0],
                'last_name' => $name[1]??'',
                'user_id' =>  $request->wpuid ??0,
                'phone_number' => $request->phone,					
                'booster_name' => $name[0],
                'country' =>   $request->billing['country'],									
                'address_1' => $request->billing['address'],
                'address_2' =>  '',
                'city' => $request->billing['city'],
                'state' =>  $request->billing['state'],
                'zip' =>  $request->billing['post_code'],													
                'email' =>  $request->email,                   
                'booster_id' =>Tenant('club_id'),
                'booster_level_id' => 1,
                'customer_tag' => 'online store customer',
                'addedsource' => 'storetool',
            ];	  

            $subtotal = 0;
            
            foreach ($order->orderitems ?? [] as $row){
                $subtotal += $row->amount*$row->qty;
            }

            $user_recipt = [
                'contact_mgr_data'=>$contact_manager_data,
                'receipts_date'=>Carbon::now()->setTimezone(config('app.timezone')),
                'receipt_title'=>$request->name,
                'receipent_org'=>$club_info['club_name'].' Store',
                'category'=>'ecommerce',
                'user_id' =>  $request->wpuid ??0,
                'amount'=>$order->total,
                'revenue'=>$revenue,
                'club_id' =>Tenant('club_id'),
                'recurring'=>'one-time',
                'camp_id'=>$order->invoice_no,
                'order_total'=>$order->total,
                'order_subtotal'=>$subtotal,
            ];

           $recipt =  $this->send_order_recipt($user_recipt);

            \App\Lib\Helper\Ordernotification::makeNotifyToAdmin($order);
            \App\Lib\NotifyToUser::sendEmail($order, $request->email, 'user');

            $prices=Orderstock::where('order_id',$order->id)->whereHas('price')->with('price')->get();
            foreach ($prices as $key => $row) {
                $current_stock=$row->price->qty;
                $order_stock=$row->qty;

                if ($order_stock >= $current_stock) {
                    $new_stock=0;
                    $stock_status=0;
                }else{
                    $new_stock=$current_stock-$order_stock;
                    $stock_status=1;
                }
                $price_row=Price::find($row->price_id);
                if (!empty($price_row) && $price_row->stock_manage ) {
                    $price_row->qty=$new_stock;
                    $price_row->stock_status=$stock_status;
                    $price_row->save();
                }
               // array_push($deletable_ids,$row->id);
            }

            if(Session::has('cart') && $cartid != null){

                $this->syncFormData($cartid,$order->id);

                Cart::destroy($cartid);
            }

            $parts = parse_url($redirect_url);

            if (isset($parts['scheme'], $parts['host'], $parts['path'])) {
                $redirect_url = $parts['scheme'] . '://' . $parts['host'] . $parts['path'];
            }

            if(Session::has('couponDiscount')){
                Session::forget('couponDiscount');
            }

            if(str_contains($redirect_url, 'login-customizer')){
               $redirect_url = str_replace('login-customizer', 'listing/'.tenant('id'), $redirect_url);
            }


            if($request->has('form_checkout')){
                
                return response("
    <script>
        window.opener.postMessage({
            type: 'ORDER_RESPONSE',
            success: 'Order placed successfully',
            invoice_id: '{$order->invoice_no}'
        }, '*');
        window.close();
    </script>
", 200)->header('Content-Type', 'text/html');

            }
            return redirect()->away($redirect_url . '/?tab=thankyou&club_id='.Tenant('club_id').'&invoice_id='.$order->invoice_no.'&type=success&message=Thanks for your purchase. Your order number is ' . $order->invoice_no);

            //return redirect()->away($redirect_url . '/?tab=thankyou&club_id='.Tenant('club_id').'&invoice_id='.$order->invoice_no.'&type=success&message=Thanks for your purchase. Your order number is ' . $order->invoice_no);
        } catch (\Throwable) {
            DB::rollback();

        // dd($th); die;
          
            return redirect()->away($redirect_url . '/?type=error&message=Oops something wrong while saving order data');
        }
        return redirect()->away($redirect_url);

    }




    public function syncFormData($cartid, $orderId)
    {
        $productFormData = ProductForm::where('cart_id', $cartid)->get();

        if(isset($productFormData) && !empty($productFormData)){

            $server_output = [];
        
            foreach($productFormData as $form){
                $formData = [];
                $data = unserialize($form->form_data);
                $data['order_id'] = $orderId;


                $info = Term::find($form->product_id);
                $data['product_title'] = $info->title;

                // $formData[$form->form_id] = array(
                //     'data'=>serialize($data),
                //     'product_id'=>$form->product_id,
                //     'order_id'=>$orderId
                // );

                $formData['form_id'] = $form->form_id;
                $formData['data'] = serialize($data);
                $formData['product_id'] = $form->product_id;
                $formData['booostr_id'] = $form->club_id;
                $formData['order_id'] = $orderId;
                $formData['product_title'] =$info->title;
           
                

            $jsonData = json_encode($formData);
        
            $url = env("WP_CLUB_URL");
        
            $url = ($url != '') ? $url."wp-json/store-api/v1/sync-store-form-data/": "https://app4.booostr.co/wp-json/store-api/v1/sync-store-form-data/";
    

            $ch = curl_init();
        
            // Set cURL options
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Content-Length: ' . strlen($jsonData)]
            );
        
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        
            $server_output[] = curl_exec($ch);

            ProductForm::find($form->id)->delete();

        }
            $form_res = '';
    
            return $server_output;
        }
        return null;

    }
    



    public function send_order_recipt($data){


        $postData = json_encode($data);
        // dd($postData);die;

        $url = env("WP_API_URL");
        
        $url = ($url != '') ? $url.'/user-recipt' : "https://app4.booostr.co/wp-json/store-api/v1/user-recipt";

        // dd($url);die;
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);     
        curl_setopt($ch, CURLOPT_USERAGENT, 'Tantent store');   
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postData); // Encode data as URL-encoded 
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']); // Set content type header
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $response = curl_exec($ch);


        // Check for cURL errors
        if (curl_errno($ch)) {
            \Log::error('cURL error in send_order_recipt: ' . curl_error($ch), ['url' => $url]);
        }
        return $response;
    }
    
    public function success(Request $request)
    {
        Cart::destroy('default');
    
        $redirect_url = Session::has('redirect_url')
            ? Session::get('redirect_url')
            : 'https://www.boostr.co';
    
        $invoice = $request->query('invoice_id', '');

        if ($redirect_url == url('/') || $redirect_url == '/' || empty($redirect_url)) {
            Session::put('invoice_no', $invoice);
            return redirect('/thanks');
        }
    
        return redirect()->away(
            $redirect_url . '/?tab=thankyou&club_id=' . Tenant('club_id') .
            '&invoice_id=' . $invoice .
            '&type=success&message=Thanks for your purchase. Your order number is ' . $invoice
        );
    }

    public function fail()
    {
        abort_if(!Session::has('order_id'),404);

        Session::forget('payment_info');
        Session::forget('fund_callback');
        Order::destroy(Session::get('order_id'));
        Session::forget('order_id');

        Session::flash('error','Payment Fail');
        return redirect('/checkout');


    }
    
    public function makepayment(Request $request)
    {
        abort_if(!Session::has('stripe_credentials'), 404);
        $credentials=Session::get('stripe_credentials');

        $stripe = Omnipay::create('Stripe');
        $token = $request->stripeToken;
        $gateway = $credentials['publishable_key'];
        $secret_key = $credentials['secret_key'];
        $main_amount = $credentials['amount'];

        $stripe->setApiKey($secret_key);

        if($token){
            $response = $stripe->purchase([
                'amount' => $main_amount,
                'currency' => $credentials['currency'],
                'token' => $token,
            ])->send();
        }


        if ($response->isSuccessful()) {
            $arr_body = $response->getData();
            $data['payment_id'] = $arr_body['id'];
            $data['payment_method'] = "stripe";
            $data['getway_id'] = $credentials['getway_id'];
            $data['payment_type'] = $credentials['payment_type'];

            $data['amount'] = $credentials['main_amount'];
            $data['charge'] = $credentials['charge'];
            $data['status'] = 1;
            $data['payment_status'] = 1;
            $data['is_fallback'] = $credentials['is_fallback'];
            Session::put('payment_info',$data);
            Session::forget('stripe_credentials');
            return redirect(Stripe::redirect_if_payment_success());
        }
        $data['payment_status'] = 0;
        Session::put('payment_info',$data);
        Session::forget('stripe_credentials');
        return redirect(Stripe::redirect_if_payment_faild());
    }


    public function get_stripe_paymentIntent(Request $request){

        if(Session::has('cartid')){
           $cartid =  Session::get('cartid');

           $total_amount = Cart::total();

           $cover_fee = 0;
           $credit_card_fee = credit_card_fee($total_amount);
    
           $booster_platform_fee = booster_club_chagre($total_amount);

           if($request->cover_fee_checkbox){
            $total_amount = $total_amount + $credit_card_fee + $booster_platform_fee;

            $credit_card_fee = credit_card_fee($total_amount);
    
            $booster_platform_fee = booster_club_chagre($total_amount);

            $total_amount = $total_amount + $credit_card_fee + $booster_platform_fee;

            $cover_fee =  $credit_card_fee + $booster_platform_fee;  
            
           }

        //    $total_application_fee = $credit_card_fee + $booster_platform_fee;

        //    $club_receives = $total_amount - $total_application_fee;

        $ticket_fee_total = 0;

        foreach (Cart::instance('default')->content() as $cartItem) {
            $productKind = DB::table('termmetas')
                ->where('term_id', $cartItem->id)
                ->where('key', 'product_kind')
                ->value('value');

            $ticketFee = DB::table('termmetas')
                ->where('term_id', $cartItem->id)
                ->where('key', 'ticket_fee')
                ->value('value');

            if (trim((string) $productKind) === 'event_ticket') {
                $ticket_fee_total += ((float) ($ticketFee ?: 0.75)) * (int) $cartItem->qty;
            }
        }

        $total_application_fee = $request->cover_fee_checkbox
            ? ($cover_fee + $ticket_fee_total)
            : ($credit_card_fee + $booster_platform_fee + $ticket_fee_total);

        $club_receives = $total_amount - $total_application_fee;

           $gateway=Getway::where('status','!=',0)->where('namespace','=',\App\Lib\Stripe::class)->first();

           $gateway_data_info = json_decode($gateway->data);

           $booostr_stripe_account = $gateway_data_info->stripe_account_id;


           Stripe::setApiKey($gateway->test_mode == 1 ? $gateway_data_info->test_secret_key : $gateway_data_info->secret_key);

           $intent = Stripe::paymentIntent::create([
            'amount' => round($total_amount * 100), // Convert to cents
            'currency' => 'usd',
            'payment_method_types' => ['card_present', 'card'],
            'capture_method' => 'automatic',
            // 'application_fee_amount' => round($cover_fee * 100),
            'application_fee_amount' => round($total_application_fee * 100),
            'transfer_data' => [
                'destination' => $booostr_stripe_account, // Booostr's Stripe account
            ],
            'metadata' => [
                'credit_card_fee' => number_format($credit_card_fee, 2),
                'booster_platform_fee' => number_format($booster_platform_fee, 2),
                'total_fees' => number_format($total_application_fee, 2),
                'club_receives' => number_format($club_receives, 2),
            ],
        ]);

           return response()->json(['total_amount' => $total_amount, 'client_secret' => $intent->client_secret], 200);

        }
        return response()->json(['error' => 'Cart ID not found'], 404);

    }


    public function thanks()
    {
        abort_if(!Session::has('invoice_no'),404);
        $orderno=Session::get('invoice_no');
        store_set_seo('Thanks');
        return view(baseview('thanks'),['orderno' => $orderno]);
    }

    public function applyTax(Request $request)
    {
        $club_info = tenant_club_info();
        
        $address = explode(',',$club_info['address']);
        //$state = trim($address[count($address)-2]);
        $store_state = isset($address[count($address)-2])?trim($address[count($address)-2]):'';

        if($request->shipping_state == '' || $store_state !== trim($request->shipping_state)){
            $tax = 0;
            Cart::setGlobalTax($tax);
        }else{
            Cart::setGlobalTax(0);
           $content = Cart::content();
            if ($content && $content->count()) {
                $content->each(function ($item, $key) {
                   // dump($item);
                   if($item->options->tax == 1){
                       $item->setTaxRate(getTaxRate());
                   }
                });
            }
        }

       $discount =  Session::has('couponDiscount') ? Session::get('couponDiscount')['onlydiscount'] : 0;

      $total_amount =  Cart::total() + $request->shipping_price;

       $credit_card_fee = credit_card_fee($total_amount);

       $booster_platform_fee = booster_club_chagre($total_amount);

       $total_amount = $total_amount;
       //$total_amount = $total_amount+$credit_card_fee + $booster_platform_fee;

       $productcartdata['cart_shipping_price'] = $request->shipping_price;
       $productcartdata['cart_subtotal'] = Cart::subtotal();
       $productcartdata['cart_tax'] = Cart::tax();
        $productcartdata['cart_total'] = Cart::total()+ $request->shipping_price;
        $productcartdata['cart_credit_card_fee'] = $credit_card_fee;
        $productcartdata['cart_booster_platform_fee'] = $booster_platform_fee;
        $productcartdata['cart_grand_total'] = $total_amount;

        return response()->json($productcartdata);
    }

}
