<?php

namespace App\Http\Controllers;

use Illuminate\Routing\Controller;

use App\Models\User;
use App\Models\Favorite;
use App\Models\DirectSaleOffer;
use App\Models\Auction;
use App\Models\Deposit;
use App\Models\AuctionType;
use App\Models\Bid;
use App\Models\Notification;
use App\Models\AuctionStatus;
use App\Models\Active;

use App\Models\AcademyCourse;
use App\Models\AcademyCourseMaterial;
use App\Models\AcademyCourseRating;
use App\Models\AcademyCourseTag;
use App\Models\AcademyCourseView;
use App\Models\AcademyPayment;
use App\Models\AcademyStudent;
use App\Models\AcademyStudentCourse;

use App\Models\PropertyEmailLog;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use DB;
use Illuminate\Http\Request;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

use App\Mail\RecommendedProperties;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;

class ApiController extends Controller
{
    protected $code = 404;
    protected $response = [];
    protected $messages = [];
    protected $total = 0;

    public function sendResponse()
    {
        return response()->json([
            'response' => $this->response,
            'messages' => $this->messages,
            'total' => $this->total,
            'code' => $this->code,
            'time' => date('c')
        ], $this->code);
    }

    /**
     * Reenvía el boletín mensual ignorando property_email_logs (uso puntual tras pruebas con redirect de email).
     * GET /api/news/auctions/force-send?token=...
     */
    public function forceSendRecommendedPropertiesNews(Request $request)
    {
        $token = $request->get('token');
        if ($token !== 'news-auctions-force-2025') {
            $this->code = 401;
            $this->messages[] = 'Token inválido';
            return $this->sendResponse();
        }

        Artisan::queue('news:auctions', ['--force' => true]);

        $this->code = 200;
        $this->response = [
            'queued' => true,
            'command' => 'news:auctions --force',
        ];
        $this->messages[] = 'Reenvío forzado encolado. Asegúrate de que queue:work esté activo.';
        return $this->sendResponse();
    }

    public function test(Request $r)
    {
        if ($r->test == 1) {

            return User::find(2516);

            $a = Active::find(12346922);
            // $a->cadastral_reference = null;
            // $a->street_view_url = null;
            // $a->street_view_status = null;
            // $a->street_view_checked_at = null;
            // $a->catastro_url = null;
            // $a->save();

            return $a;

            Schema::table('actives', function (Blueprint $table) {
                if (!Schema::hasColumn('actives', 'lat')) {
                    $table->decimal('lat', 10, 7)->nullable()->after('area');
                }
                if (!Schema::hasColumn('actives', 'lng')) {
                    $table->decimal('lng', 10, 7)->nullable()->after('lat');
                }
                if (!Schema::hasColumn('actives', 'cadastral_reference')) {
                    $table->string('cadastral_reference', 50)->nullable()->after('lng');
                }
                if (!Schema::hasColumn('actives', 'street_view_url')) {
                    $table->text('street_view_url')->nullable()->after('cadastral_reference');
                }
                if (!Schema::hasColumn('actives', 'street_view_status')) {
                    $table->string('street_view_status', 32)->nullable()->after('street_view_url');
                }
                if (!Schema::hasColumn('actives', 'street_view_checked_at')) {
                    $table->timestamp('street_view_checked_at')->nullable()->after('street_view_status');
                }
                if (!Schema::hasColumn('actives', 'catastro_url')) {
                    $table->text('catastro_url')->nullable()->after('street_view_checked_at');
                }
            });

            return "ok";

            // return Deposit::whereIn('id',[205,206])->delete();

            /*return AcademyCourseTag::truncate();

            Schema::disableForeignKeyConstraints();

            [AcademyCourse::truncate(),AcademyCourseMaterial::truncate(),AcademyCourseRating::truncate(),AcademyCourseTag::truncate(),
                AcademyCourseView::truncate(),AcademyPayment::truncate(),AcademyStudent::truncate(),AcademyStudentCourse::truncate()];

            return Schema::enableForeignKeyConstraints();*/

            // return AcademyStudentCourse::all();
            // return AcademyCourseView::all();

            // Agregar el campo a actives
            /*Schema::table('actives', function (Blueprint $table) {
                $table->boolean('requires_academy_access')->default(false)->after('id');
                $table->index('requires_academy_access');
            });

            // Eliminar el campo de auctions
            Schema::table('auctions', function (Blueprint $table) {
                $table->dropForeign(['requires_academy_course_id']);
                $table->dropIndex(['requires_academy_course_id']);
                $table->dropColumn('requires_academy_course_id');
            });

            return;*/

            /*$pe = PropertyEmailLog::first();
            $pe->status = "pending";
            $pe->save();*/

            // return AcademyCourseView::all();

            /*return Schema::create('academy_course_ratings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('course_id')->constrained('academy_courses')->onDelete('cascade');
                $table->foreignId('student_id')->constrained('academy_students')->onDelete('cascade');
                $table->integer('rating')->unsigned(); // 1-5 estrellas
                $table->text('comment')->nullable(); // Comentario opcional
                $table->timestamps();
                $table->softDeletes();

                // Un estudiante solo puede valorar un curso una vez
                $table->unique(['course_id', 'student_id']);
                $table->index('course_id');
                $table->index('student_id');
                $table->index('rating');
            });

            Schema::disableForeignKeyConstraints();

            [AcademyCourseView::truncate(),AcademyStudent::truncate(),AcademyPayment::truncate(),AcademyStudentCourse::truncate()];

            return Schema::enableForeignKeyConstraints();*/

            $user = User::find(3566);
            $auctions = Auction::find([10719,10668,10667]);

            // return $auctions[0]->active;

            /*Mail::to("info@oportunalia.com")
                ->send(new RecommendedProperties($user, $auctions));

            Mail::to("inesizuzquiza@zelsior.es")
                ->send(new RecommendedProperties($user, $auctions));*/

            // Preparar las subastas para el correo
            /*$preparedAuctions = $auctions->map(function ($auction) {
                $auction->parseForEmail();
                return $auction;
            });

            $auctionsCount = $preparedAuctions->count();
            
            return view('emails.recommended-properties-template', [
                'firstname' => $user->firstname,
                'auctions' => $preparedAuctions,
                'title' => 'Propiedades que te pueden interesar',
                'preheader' => 'Hemos encontrado ' . $auctionsCount . ' propiedades que coinciden con tus preferencias',
                'description' => 'Hemos encontrado ' . $auctionsCount . ' ' . ($auctionsCount == 1 ? 'propiedad' : 'propiedades') . ' que coinciden con tus preferencias:',
                'city' => null,
                'province' => null,
                'logo_url' => url('/assets/logo/head_email.png'),
                'brand_primary' => config('brand.colors.primary', '#21B6B0'),
                'brand_accent' => config('brand.colors.accent', '#DF5E46'),
                'contact_url' => url('/contacto'),
                'property_url' => null,
                'cta_text' => null,
                'social_web' => null,
                'social_instagram' => null,
                'social_linkedin' => null,
                'legal_text' => null,
            ]);*/

            // return Mail::to("macarenarojo@zelsior.es")
            return Mail::to("macarojochin@gmail.com")
            // return Mail::to("solanojorge92@hotmail.com")
            // return Mail::to("jorgesolano92@gmail.com")
                ->send(new RecommendedProperties($user, $auctions));

            /*Mail::to("inesizuzquiza@zelsior.es")
                ->send(new RecommendedProperties($user, $auctions));

            return Mail::to(brand_email('contact'))
                ->send(new RecommendedProperties($user, $auctions));*/

            // return PropertyEmailLog::all();

            return [AcademyPayment::truncate(),AcademyStudentCourse::truncate()];
            return AcademyStudentCourse::truncate();

            Schema::create('academy_course_materials', function (Blueprint $table) {
                $table->id();
                $table->foreignId('course_id')->constrained('academy_courses')->onDelete('cascade');
                $table->string('file_name'); // Nombre original del archivo
                $table->string('file_path'); // Ruta donde se guardó el archivo
                $table->string('file_type')->nullable(); // Tipo MIME del archivo
                $table->string('file_extension')->nullable(); // Extensión del archivo (pdf, doc, jpg, etc.)
                $table->unsignedBigInteger('file_size')->nullable(); // Tamaño en bytes
                $table->string('display_name')->nullable(); // Nombre para mostrar (opcional)
                $table->text('description')->nullable(); // Descripción del material (opcional)
                $table->integer('order')->default(0); // Orden de visualización
                $table->timestamps();
                $table->softDeletes();

                $table->index('course_id');
                $table->index('order');
            });

            Schema::create('academy_students', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null');
                $table->string('email')->unique();
                $table->string('firstname');
                $table->string('lastname');
                $table->string('password');
                $table->timestamp('academy_registered_at')->useCurrent();
                $table->timestamps();
                $table->softDeletes();

                $table->index('email');
                $table->index('user_id');
            });

            Schema::create('academy_courses', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->text('description')->nullable();
                $table->string('thumbnail_path')->nullable();
                $table->string('video_path')->nullable();
                $table->text('video_url')->nullable(); // Para videos externos
                $table->decimal('price', 10, 2)->nullable();
                $table->boolean('is_free')->default(false);
                $table->integer('order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->softDeletes();

                $table->index('is_free');
                $table->index('is_active');
                $table->index('order');
            });

            Schema::create('academy_course_tags', function (Blueprint $table) {
                $table->id();
                $table->foreignId('course_id')->constrained('academy_courses')->onDelete('cascade');
                $table->string('tag_name');
                $table->timestamps();

                $table->index('course_id');
                $table->index('tag_name');
                $table->unique(['course_id', 'tag_name']);
            });

            Schema::create('academy_student_courses', function (Blueprint $table) {
                $table->id();
                $table->foreignId('student_id')->constrained('academy_students')->onDelete('cascade');
                $table->foreignId('course_id')->constrained('academy_courses')->onDelete('cascade');
                $table->enum('payment_status', ['pending', 'paid', 'failed', 'refunded'])->default('pending');
                $table->string('stripe_payment_intent_id')->nullable();
                $table->timestamp('purchased_at')->nullable();
                $table->timestamps();

                $table->unique(['student_id', 'course_id']);
                $table->index('student_id');
                $table->index('course_id');
                $table->index('payment_status');
                $table->index('stripe_payment_intent_id');
            });

            Schema::create('academy_course_views', function (Blueprint $table) {
                $table->id();
                $table->foreignId('student_id')->constrained('academy_students')->onDelete('cascade');
                $table->foreignId('course_id')->constrained('academy_courses')->onDelete('cascade');
                $table->timestamp('viewed_at')->useCurrent();
                $table->integer('progress_percentage')->default(0); // 0-100
                $table->integer('last_position')->default(0); // En segundos
                $table->timestamps();

                $table->index('student_id');
                $table->index('course_id');
                $table->index('viewed_at');
                $table->index(['student_id', 'course_id']);
            });

            Schema::create('academy_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('student_id')->constrained('academy_students')->onDelete('cascade');
                $table->foreignId('course_id')->constrained('academy_courses')->onDelete('cascade');
                $table->string('stripe_payment_intent_id')->unique();
                $table->decimal('amount', 10, 2);
                $table->string('currency', 3)->default('EUR');
                $table->enum('status', ['pending', 'succeeded', 'failed', 'refunded', 'partially_refunded'])->default('pending');
                $table->timestamp('paid_at')->nullable();
                $table->timestamp('refunded_at')->nullable();
                $table->text('stripe_response')->nullable(); // JSON response completo
                $table->timestamps();

                $table->index('student_id');
                $table->index('course_id');
                $table->index('stripe_payment_intent_id');
                $table->index('status');
                $table->index('paid_at');
            });

            // estos datos son para poder vincular un auction con un curso comprado
            Schema::table('auctions', function (Blueprint $table) {
                $table->foreignId('requires_academy_course_id')->nullable()->after('id')->constrained('academy_courses')->onDelete('set null');
                $table->index('requires_academy_course_id');
            });

            Schema::create('property_email_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->onDelete('cascade');
                $table->foreignId('auction_id')->constrained()->onDelete('cascade');
                $table->enum('status', ['pending', 'sent', 'failed'])->default('pending');
                $table->timestamp('sent_at')->nullable();
                $table->text('error_message')->nullable();
                $table->timestamps();
    
                // Índice único para evitar duplicados
                $table->unique(['user_id', 'auction_id']);
                
                // Índices para búsquedas rápidas
                $table->index('user_id');
                $table->index('auction_id');
                $table->index('status');
                $table->index('sent_at');
            });

            /*Schema::table('notifications', function(Blueprint $table) {
                //
                $table->integer('notification_status')->nullable();
            });*/

            // return Notification::get()->last();

            // return Active::where('name','Activo de prueba Ceroideas')->first();

            /*$at = new AuctionType;
            $at->name = "Cesión de Crédito";
            $at->save();*/

            return AuctionType::all();
            /*$auctions = Auction::where('auction_type_id',2)->where('auction_status_id',1)->get();

            foreach ($auctions as $key => $value) {
                $value->background = 1;
                $value->save();
            }*/

            /*$response = Http::withHeaders([
                'Api-Key' => "G921CBlEVogm16vF5DTWhQt8qtPg65Pac50ud7sdZRVPKqT1FNF8NLg9KOehnhKE",
                'X-Source' => "2af813dd-057a-4995-911a-0b4004ecbdd7",
                'Content-Type' => 'application/json'
            ])->delete('https://imports.gw.fotocasa.pro/api/v2/property/'.base64_encode(6692));

            $response->throw();*/

            // return $auctions;

        }else{

            return Bid::where('auction_id',8771)->delete();

            /*return User::create([
                "username" => "test",
                "firstname" => "test",
                "lastname" => "test",
                "birthdate" => "2000-01-01",
                "email" => "test@atlantelt.com",
                "phone" => "664439999",
                "address" => "Av. Andalucia 96 bajo A D",
                "cp" => "23005",
                "city" => "Jaen",
                "role_id" => 1,
                "province_id" => 57,
                "country_id" => 1,
                "document_number" => "77690260D",
                "lang" => "es",
                "confirmed" => 1,
                "status" => 1,
                "notification_news" => 0,
                "notification_auctions" => 0,
                "notification_favorites" => 1,
                "number_login" => 1057,
                "activation_token" => null,
                "recover_token" => null,
                "wp_id" => null,
                "referenced" => null,
                "campaign" => null,
                "password" => bcrypt('12345678')
            ]);*/
            /*$data = $this->getPlaceDetails("ChIJ1U_waTRGOKERcVtat3bJMmQ");

            foreach ($data['result']['reviews'] as $key => &$value) {
                $value['image_url'] = "https://upload.wikimedia.org/wikipedia/commons/thumb/c/c1/Google_%22G%22_logo.svg/800px-Google_%22G%22_logo.svg.png";
            }
            return $data['result'];*/
        }
    }

    function getPlaceDetails($placeId) {
        $apiKey = "AIzaSyB_C8Ha-D7hnfR7-2wNBWaqT9trD_bctxs";
        $url = "https://maps.googleapis.com/maps/api/place/details/json?language=es&place_id={$placeId}&fields=name,rating,reviews&key={$apiKey}";

        // Inicializar cURL
        $ch = curl_init();

        // Configurar opciones
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        // Ejecutar solicitud
        $response = curl_exec($ch);

        // Manejo de errores
        if (curl_errno($ch)) {
            return ['error' => curl_error($ch)];
        }

        curl_close($ch);

        // Retornar datos en formato JSON
        return json_decode($response, true);
    }
  
}
