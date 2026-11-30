<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class RecommendedProperties extends Mailable
{
    use Queueable, SerializesModels;

    private $user;
    private $auctions;

    /**
     * Create a new message instance.
     *
     * @param User $user
     * @param \Illuminate\Support\Collection $auctions
     */
    public function __construct(User $user, $auctions)
    {
        $this->subject(config('app.name') . ' - Propiedades que te pueden interesar');
        $this->from(env('MAIL_FROM_ADDRESS'), config('app.name'));
        $this->user = $user;
        $this->auctions = $auctions;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        // Preparar las subastas para el correo
        $preparedAuctions = $this->auctions->map(function ($auction) {
            $auction->parseForEmail();
            return $auction;
        });

        $auctionsCount = $preparedAuctions->count();
        
        return $this->view('emails.recommended-properties-template', [
            'firstname' => $this->user->firstname,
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
            'user' => $this->user
        ]);
    }
}

