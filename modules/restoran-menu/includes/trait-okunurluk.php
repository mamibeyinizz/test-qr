<?php

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Menü metinlerinin okunurluk kuralı (TEK KAYNAK).
 *
 * Her metin rengi, üzerinde durduğu zeminle ölçülür: WCAG 4,5:1, büyük yazıda 3:1.
 * Yetmiyorsa yalnız o yüzeyde ezilir; okunan seçim için kural basılmaz. Bütün renkler
 * varsayılandaysa kural hiç işlemez: koyu varsayılan görünüm aynı kalır.
 * Açık/koyu anahtarı (data-qrms-tema) kendi paletini kullanır, kural orada devre dışıdır.
 */
trait RMA_Okunurluk_Trait {

    /**
     * Yüzeyler: seçici + zemin (+ yüzeyin opaklığı ve arkasındaki renk).
     *
     * @param array $c Renk ayarları.
     * @param array $nd Kayar başlık ayarları.
     * @return array<string,array>
     */
    private function okunurluk_yuzeyleri( $c, $nd ) {
        return [
            'zemin'   => [ [ '.rma-content', '.rma-loader', '.rma-active-chips', '.rma-panel-sheet' ], $c['bg'] ],
            'serit'   => [ [ '.rma-toolbar' ], $this->renk_karistir( $c['text'], $c['card'], 0.06 ) ], // --rma-field-bg
            'nav'     => [ [ '.rma-nav' ], $nd['bg'] ],
            'kart'    => [ [ '.rma-card', '.rma-sort-pill', '.rma-filter-card', '.rma-range-input', '.rma-panel-close' ], $c['card'] ],
            'solgun'  => [ [ '.rma-card.is-tukendi', '.rma-card.is-servis-disi' ], $c['card'], 0.72, $c['bg'] ],
            'hap'     => [ [ '.rma-chip:not(.rma-chip-clear)' ], $c['card'] ],
            'pencere' => [ [ '.rma-modal-box', '.qrms-ps-root' ], $c['modal_bg'] ],
            'vurgu'   => [ [ '.rma-toolbar', '.rma-panel-sheet', '.rma-card', '.rma-modal-box', '.qrms-ps-root' ], $c['accent'] ],
            'sayfa'   => [ [ '.rma-qr-notice' ], $c['page_bg'] ],
        ];
    }

    /**
     * Metinler: değişken, renk, yazı ölçüsü ve bulunduğu yüzeyler.
     *
     * Yüzey değeri, metnin altına binen yarı saydam tonlardır ([renk, oran]); metin hem
     * çıplak zeminde hem her tonda okunmalıdır ('dolgu' => true: yalnız tonlarda).
     * 'ton' => true: renk tonu korunarak koyulaşır ya da açılır.
     *
     * @param array $c  Renk ayarları.
     * @param array $t  Tipografi ayarları.
     * @param array $nd Kayar başlık ayarları.
     * @return array<int,array>
     */
    private function okunurluk_metinleri( $c, $t, $nd ) {
        $varsayilan = $this->get_color_defaults();
        $baslik     = $c['section_title'] !== $varsayilan['section_title'] ? $c['section_title'] : $t['heading_color'];
        $baslik_b   = $this->buyuk_yazi_mi( $t['heading_size'], $t['heading_weight'] );
        $vurgu      = $c['accent'];
        $altin      = '#c9a84c';

        return [
            [ 'section-title', $baslik, 'buyuk' => $baslik_b, 'yer' => [ 'zemin' => [] ] ],
            [ 'oneri-baslik', $vurgu, 'buyuk' => $baslik_b, 'ton' => true, 'yer' => [ 'zemin' => [] ] ],
            [ 'text', $c['text'], 'yer' => [ 'zemin' => [], 'serit' => [], 'nav' => [], 'kart' => [], 'pencere' => [] ] ],
            [ 'body-color', $t['body_color'], 'buyuk' => $this->buyuk_yazi_mi( $t['body_size'], $t['body_weight'] ), 'yer' => [ 'kart' => [] ] ],
            [ 'desc', $c['desc'], 'ton' => true, 'yer' => [ 'zemin' => [], 'serit' => [], 'kart' => [], 'pencere' => [] ] ],
            [ 'desc-color', $t['desc_color'], 'ton' => true, 'yer' => [ 'kart' => [] ] ],
            [ 'ipucu', $c['desc'], 'opak' => 0.9, 'ton' => true, 'yer' => [ 'serit' => [] ] ],
            [ 'sure', $c['desc'], 'opak' => 0.7, 'ton' => true, 'yer' => [ 'kart' => [] ] ],
            [ 'accent-text', $vurgu, 'ton' => true, 'yer' => [
                'zemin'   => [ [ $vurgu, 0.12 ] ],
                'serit'   => [ [ $vurgu, 0.10 ] ],
                'kart'    => [ [ $vurgu, 0.16 ] ],
                'pencere' => [ [ $altin, 0.14 ] ],
            ] ],
            [ 'hap-yazi', $vurgu, 'opak' => 0.75, 'ton' => true, 'yer' => [ 'hap' => [ [ $vurgu, 0.12 ], [ $vurgu, 0.22 ] ] ] ],
            [ 'price-color', $t['price_color'], 'buyuk' => $this->buyuk_yazi_mi( $t['price_size'], 700 ), 'ton' => true, 'yer' => [ 'kart' => [] ] ],
            [ 'pencere-fiyat', $t['price_color'], 'buyuk' => $this->buyuk_yazi_mi( 1.28, 700 ), 'ton' => true, 'yer' => [ 'pencere' => [] ] ],
            [ 'kampanya-fiyat', $altin, 'ton' => true, 'yer' => [ 'kart' => [], 'pencere' => [] ] ],
            [ 'pencere-baslik', $c['text'], 'buyuk' => $this->buyuk_yazi_mi( $t['modal_title_size'], 700 ), 'yer' => [ 'pencere' => [] ] ],
            [ 'filter-btn-text', $c['filter_btn_text'], 'ton' => true, 'yer' => [ 'zemin' => [], 'serit' => [] ] ],
            [ 'vurgu-yazi', '#0a0a0a', 'yer' => [ 'vurgu' => [] ] ],
            [ 'vurgu-metin', $c['bg'], 'yer' => [ 'vurgu' => [] ] ],
            [ 'sepet-dugme', '#e8d9a8', 'dolgu' => true, 'yer' => [ 'pencere' => [ [ '#1c180f', 0.6 ], [ '#0e0c08', 0.75 ] ] ] ],
            [ 'qr-not', '#999999', 'ton' => true, 'yer' => [ 'sayfa' => [] ] ],
            [ 'qr-serit', '#666666', 'ton' => true, 'yer' => [ 'sayfa' => [ [ '#000000', 0.03 ] ] ] ],
            [ 'notr', '#888888', 'ton' => true, 'yer' => [ 'pencere' => [ [ '#787878', 0.09 ] ] ] ],
            [ 'uyari', '#c94b4b', 'ton' => true, 'yer' => [ 'pencere' => [ [ '#d64545', 0.08 ] ] ] ],
            [ 'tukendi', '#e74c3c', 'ton' => true, 'yer' => [ 'pencere' => [ [ '#8b1e1e', 0.18 ], [ '#c0392b', 0.14 ] ] ] ],
            [ 'nav-text', $nd['text'], 'ton' => true, 'yer' => [ 'nav' => [] ] ],
            [ 'nav-active-yazi', $nd['active'], 'ton' => true, 'yer' => [ 'nav' => [] ] ],
        ];
    }

    /**
     * Kuralın CSS'i; ezilecek metin yoksa boş.
     *
     * @param array $c  Renk ayarları.
     * @param array $t  Tipografi ayarları.
     * @param array $nd Kayar başlık ayarları.
     * @return string
     */
    private function okunurluk_css( $c, $t, $nd ) {
        $v_c  = $this->get_color_defaults();
        $v_nd = $this->get_nav_design_defaults();
        $v_t  = $this->get_typo_defaults();
        $sec  = function ( $c, $t, $nd ) {
            return array_map( 'strtolower', array_map( 'strval', array_merge(
                array_values( array_intersect_key( $c, $this->get_color_defaults() ) ),
                [ $t['heading_color'], $t['body_color'], $t['desc_color'], $t['price_color'], $nd['bg'], $nd['text'], $nd['active'] ]
            ) ) );
        };
        if ( $sec( array_merge( $v_c, $c ), $t, $nd ) === $sec( $v_c, $v_t, $v_nd ) ) {
            return '';
        }

        $yuzeyler = $this->okunurluk_yuzeyleri( $c, $nd );
        $kurallar = [];

        foreach ( $this->okunurluk_metinleri( $c, $t, $nd ) as $m ) {
            if ( isset( $m['yer']['kart'] ) ) {
                $m['yer']['solgun'] = $m['yer']['kart'];
            }
            $degerler = [];
            foreach ( $m['yer'] as $yuzey => $tonlar ) {
                $degerler[ $yuzey ] = $this->okunur_renk( $m[1], $yuzeyler[ $yuzey ], $tonlar, $m );
            }
            // Yüzeyler iç içedir: biri ezilince diğerleri kendi değerini açıkça taşır.
            if ( array_diff( $degerler, [ $m[1] ] ) ) {
                foreach ( $degerler as $yuzey => $renk ) {
                    $kurallar[ $yuzey ][] = "--rma-{$m[0]}:{$renk}";
                }
            }
        }

        $css = '';
        foreach ( $yuzeyler as $yuzey => $y ) {
            if ( ! empty( $kurallar[ $yuzey ] ) ) {
                $css .= 'html:not([data-qrms-tema]) :is(' . implode( ',', $y[0] ) . '){' . implode( ';', $kurallar[ $yuzey ] ) . "}\n";
            }
        }

        // İşletmenin kendi rozetleri ürün penceresinde rengini satır içi taşır.
        foreach ( array_unique( array_column( RMA_Ozel_Rozet::tanimlar(), 'renk' ) ) as $renk ) {
            $yeni = $this->okunur_renk( $renk, $yuzeyler['pencere'], [ [ $renk, 0.14 ] ], [ 'ton' => true ] );
            if ( $yeni !== $renk ) {
                $css .= "html:not([data-qrms-tema]) .rma-attr.rma-attr-ozel[style*=\"{$renk}\"]{color:{$yeni}}\n";
            }
        }

        return $css;
    }

    /**
     * Renk yüzeyinde okunuyorsa kendisi, değilse okunan en yakın karşılığı.
     *
     * @param string $renk   Seçilen renk.
     * @param array  $yuzey  okunurluk_yuzeyleri() öğesi.
     * @param array  $tonlar Zemine binen [renk, oran] listesi.
     * @param array  $m      'buyuk', 'opak', 'ton', 'dolgu' (bkz. okunurluk_metinleri()).
     * @return string
     */
    private function okunur_renk( $renk, $yuzey, $tonlar, $m ) {
        $zeminler = empty( $m['dolgu'] ) ? [ $yuzey[1] ] : [];
        foreach ( $tonlar as $ton ) {
            $zeminler[] = $this->renk_karistir( $ton[0], $yuzey[1], $ton[1] );
        }
        $esik = empty( $m['buyuk'] ) ? 4.5 : 3;
        $olc  = function ( $r ) use ( $zeminler, $yuzey, $m ) {
            $en_az = 21.0;
            foreach ( $zeminler as $z ) {
                $y = $this->renk_karistir( $r, $z, $m['opak'] ?? 1 );
                if ( isset( $yuzey[2] ) ) {
                    $y = $this->renk_karistir( $y, $yuzey[3], $yuzey[2] );
                    $z = $this->renk_karistir( $z, $yuzey[3], $yuzey[2] );
                }
                $en_az = min( $en_az, $this->renk_kontrasti( $y, $z ) );
            }
            return $en_az;
        };
        if ( $olc( $renk ) >= $esik ) {
            return $renk;
        }

        $hedef = QRMS_Ana_Sayfa::yazi_rengi( $zeminler[0] );
        if ( $olc( $hedef ) < $esik ) { // Orta ton zemin: yalnız tam siyah ya da beyaz yeter.
            $hedef = $olc( '#000000' ) >= $olc( '#ffffff' ) ? '#000000' : '#ffffff';
        }
        for ( $pay = ! empty( $m['ton'] ) ? 0.05 : 1; $pay < 1; $pay += 0.05 ) {
            $aday = $this->renk_karistir( $hedef, $renk, $pay );
            if ( $olc( $aday ) >= $esik + 0.05 ) { // Tarayıcının yuvarlama payı.
                return $aday;
            }
        }

        return $hedef;
    }

    /**
     * WCAG büyük yazı: en az 24px ya da 18,66px kalın.
     *
     * @param mixed $rem    Yazı boyu (rem).
     * @param mixed $kalin  Kalınlık.
     * @return bool
     */
    private function buyuk_yazi_mi( $rem, $kalin ) {
        $px = 16 * (float) $rem;

        return $px >= 24 || ( $px >= 18.66 && (int) $kalin >= 700 );
    }

    /**
     * #rgb / #rrggbb kanalları; hex değilse ("transparent") boş.
     *
     * @param string $renk Renk.
     * @return int[]
     */
    private function renk_kanallari( $renk ) {
        $hex = ltrim( (string) sanitize_hex_color( $renk ), '#' );
        if ( 3 === strlen( $hex ) ) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }

        return 6 === strlen( $hex ) ? array_map( 'hexdec', str_split( $hex, 2 ) ) : [];
    }

    /**
     * $ust rengini $oran opaklıkla $alt üstüne bindirir. Hex olmayan renk ölçülemez: $alt döner.
     *
     * @param string $ust  Üst renk.
     * @param string $alt  Alt renk.
     * @param float  $oran 0–1.
     * @return string
     */
    private function renk_karistir( $ust, $alt, $oran ) {
        $u = $this->renk_kanallari( $ust );
        $a = $this->renk_kanallari( $alt );
        if ( ! $u || ! $a ) {
            return $oran >= 1 ? $ust : $alt;
        }
        $hex = '#';
        foreach ( $u as $i => $k ) {
            $hex .= sprintf( '%02x', (int) round( $k * $oran + $a[ $i ] * ( 1 - $oran ) ) );
        }

        return $hex;
    }

    /**
     * İki rengin WCAG kontrast oranı.
     *
     * @param string $a Renk.
     * @param string $b Renk.
     * @return float Renklerden biri hex değilse ölçülemez: 21.
     */
    private function renk_kontrasti( $a, $b ) {
        $isik = [];
        foreach ( [ $a, $b ] as $renk ) {
            $kanal = $this->renk_kanallari( $renk );
            if ( ! $kanal ) {
                return 21.0;
            }
            $toplam = 0.0;
            foreach ( [ 0.2126, 0.7152, 0.0722 ] as $i => $agirlik ) {
                $k       = $kanal[ $i ] / 255;
                $toplam += $agirlik * ( $k <= 0.03928 ? $k / 12.92 : pow( ( $k + 0.055 ) / 1.055, 2.4 ) );
            }
            $isik[] = $toplam;
        }

        return ( max( $isik ) + 0.05 ) / ( min( $isik ) + 0.05 );
    }
}
