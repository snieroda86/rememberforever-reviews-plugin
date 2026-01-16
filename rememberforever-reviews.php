<?php
/**
 * Plugin Name:       Remember Forever Reviews
 * Plugin URI:        https://www.rememberme-forever.com/pl/
 * Description:       Remember Forever Reviews  from ETSY
 * Version:           1.0
 * Requires at least: 5.6
 * Requires PHP:      7.2
 * Author:            Sebastian Nieroda
 * Author URI:        https://www.web4you.biz.pl
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       rfr-reviews
 * Domain Path:       /languages
 */

if(!defined('ABSPATH')){
	exit;
}
/**
 * Dodanie strony w panelu admina
 */
add_action('admin_menu', function () {
    add_menu_page(
        'Opinie ETSY',
        'Opinie ETSY',
        'manage_options',
        'reviews-gallery-slider-etsy',
        'etsy_reviews_admin_page',
        'dashicons-format-gallery'
    );
});

/**
 * Admin scpipts
 */
add_action('admin_enqueue_scripts', function ($hook) {
    if ($hook !== 'toplevel_page_reviews-gallery-slider-etsy') {
        return;
    }

    wp_enqueue_style( 'frf-admin-style', plugin_dir_url(__FILE__) . 'assets/admin.css');

    wp_enqueue_media();
    wp_enqueue_script(
        'rfr-admin',
        plugin_dir_url(__FILE__) . 'assets/admin.js',
        ['jquery'],
        null,
        true
    );
});


/**
 * Admin page
 */
function etsy_reviews_admin_page()
{
    $image_ids = get_option('rfr_etsy_gallery_images', '');
    ?>
    <div class="wrap">
        <h1>Opinie klientów ETSY</h1>

        <button class="button button-primary" id="sgs-select-images">
            Wybierz obrazki
        </button>

        <div id="sgs-preview" class="<?php echo (!empty($image_ids)) ? 'sgs-padding' : '' ?>"  style="margin-top:20px; display:flex; gap:10px; flex-wrap:wrap;">
            <?php
            if ($image_ids) {
                foreach (explode(',', $image_ids) as $id) {
                    $thumb = wp_get_attachment_image_url($id, 'thumbnail');
                    if (!$thumb) continue;
                    ?>
                    <div class="sgs-image" data-id="<?php echo esc_attr($id); ?>">
                        <span class="sgs-remove">&times;</span>
                        <img src="<?php echo esc_url($thumb); ?>">
                    </div>
                    <?php
                }
            }
            ?>
        </div>


        <?php if (!$image_ids) : ?>
            <div class="rfr-notice-warning" style="margin-top:10px;">
                Dodaj zdjęcia opinii do galerii
            </div>
        <?php endif; ?>


        <form method="post">
            <?php wp_nonce_field('sgs_save_images'); ?>

            <input type="hidden"
                   name="sgs_images"
                   id="sgs-images-field"
                   value="<?php echo esc_attr($image_ids); ?>">

            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="rfr_etsy_shop_url">Adres URL sklepu Etsy</label>
                    </th>
                    <td>
                        <input type="url"
                               id="rfr_etsy_shop_url"
                               name="rfr_etsy_shop_url"
                               value="<?php echo esc_attr(get_option('rfr_etsy_shop_url', '')); ?>"
                               class="regular-text"
                                />

                        
                    </td>
                </tr>
            </table>

            <p class="submit">
                <button type="submit" class="button button-primary">
                    Zapisz galerię
                </button>
            </p>
        </form>

    </div>
    <?php
}

/**
 * Save images ids 
 */
add_action('admin_init', function () {
    if (!isset($_POST['sgs_images'])) {
        return;
    }

    if (!wp_verify_nonce($_POST['_wpnonce'], 'sgs_save_images')) {
        return;
    }

    $ids = array_filter(
        array_map('absint', explode(',', $_POST['sgs_images']))
    );

    update_option('rfr_etsy_gallery_images', implode(',', $ids));
    
    if (isset($_POST['rfr_etsy_shop_url'])) {
        update_option(
            'rfr_etsy_shop_url',
            esc_url_raw($_POST['rfr_etsy_shop_url'])
        );
    }

});


/**
 *  Slider shortcode
 */
add_shortcode('rfr_etsy_slider', function () {
    $image_ids = get_option('rfr_etsy_gallery_images');
    $etsy_shop_url = get_option('rfr_etsy_shop_url');

    if (!$image_ids) {
        return;
    }

    $ids = explode(',', $image_ids);

    ob_start();
    ?>
    <style type="text/css">
        .rfr-slider-reviews-container{
            padding: 30px 0;   
        }
        .rfr-slick-slider{
            margin-bottom: 40px;
        }
        .rfr-slick-slider .slick-dots {
            list-style: none;
            display: -webkit-box;
            display: -moz-box;
            display: -ms-flexbox;
            display: -webkit-flex;
            display: flex;
            -webkit-box-pack: center;
            -moz-box-pack: center;
            -ms-flex-pack: center;
            -webkit-justify-content: center;
            justify-content: center;
            padding: 0;
        }

        .rfr-slick-slider .slick-dots li {
            margin: 3px;
            width: auto !important;
            height: auto !important;

        }

        .rfr-slick-slider .slick-dots li button {
            font-size: 0;
            border: 0;
            background: #fff;
            border: 1px solid #DCDCDC; 
            width: 10px !important;
            height: 10px !important;
            padding: 0;
            -webkit-appearance: none;
               -moz-appearance: none;
                    appearance: none;
            cursor: pointer;
        }

        .rfr-slick-slider .slick-dots li.slick-active button {
            background: #960F01;
            border: 1px solid #960F01; 
        }
        .rfr-slick-slider .slick-dots li button:before{
            display: none !important;
        }
        .rfr-slick-slider-header{
            padding-bottom: 30px;
        }
        .rfr-reviews-header-row{
            display: flex;
        }

        .rfr-col-icon{
            width: 65px;
        }
        /*.rfr-col-icon img{
            width: 70px
        }*/

        .rfr-col-headings{
            width: calc(100% - 65px );
        }

        .rfr-col-headings a{
            color: #960f01;
            text-decoration: underline;
            text-transform: uppercase;

        }
        .arrow-rfr{
            width: 20px;
        }
         .rfr-slick-slider .slick-list{
            margin-left: -8px;
            margin-right: -8px;

         }
        .rfr-slick-slider .slick-slide{
            padding: 8px;
        }

    </style>
    <div class="rfr-slick-slider-header">
        <div class="rfr-reviews-header-row">
            <div class="rfr-col-icon">
                <img src="<?php echo plugin_dir_url(__FILE__) ?>/images/icon-review-50.png">
            </div>
            <div class="rfr-col-headings">
                <h3>
                    <?php _e('ETSY FEEDBACKS' , 'rfr-reviews'); ?>
                </h3>
                <?php if ( ! empty($etsy_shop_url) && filter_var($etsy_shop_url, FILTER_VALIDATE_URL) ) : ?>
                    <p>
                        <span>
                            <img class="arrow-rfr" src="<?php echo plugin_dir_url(__FILE__) ?>/images/icon-arrow-30.png">
                        </span>
                        <span>
                            <a href="<?php echo esc_url($etsy_shop_url); ?>" target="_blank" rel="noopener noreferrer">
                                <?php _e('Check our ETSY shop', 'rfr-reviews'); ?>
                            </a>    
                        </span>
                        
                    </p>
                <?php endif; ?>
            </div>
        </div>

    </div>
    <div class="rfr-slick-slider">
        <?php foreach ($ids as $id): 
            $url = wp_get_attachment_image_url($id, 'large');
            if (!$url) continue;
        ?>
            <div class="rfr-slide">
                <img src="<?php echo esc_url($url); ?>" alt="">
            </div>
        <?php endforeach; ?>
    </div>
    <script type="text/javascript">
    jQuery(document).ready(function($){
        if ($.fn.slick) {
            $('.rfr-slick-slider').not('.slick-initialized').slick({
                dots: true,
                arrows: false,
                infinite: true,
                slidesToShow: 2,
                slidesToScroll: 1,

                responsive: [
                    {
                      breakpoint: 1024,
                      settings: {
                        slidesToShow: 2,
                        slidesToScroll: 1,
                        infinite: true,
                        dots: true,
                        arrows: false,
                      }
                    },
                    {
                      breakpoint: 800,
                      settings: {
                        slidesToShow: 2,
                        slidesToScroll: 1,
                        infinite: true,
                        dots: true,
                        arrows: false,
                        vertical: false,
                        verticalSwiping : false
                      }
                    },
                    {
                      breakpoint: 680,
                      settings: {
                        slidesToShow: 1,
                        slidesToScroll: 1,
                        infinite: true,
                        dots: true,
                        arrows: false,
                        vertical: true,
                        verticalSwiping : true
                      }
                    },
                    {
                      breakpoint: 480,
                      settings: {
                        slidesToShow: 1,
                        slidesToScroll: 1,
                        infinite: true,
                        dots: true,
                        arrows: false,
                         vertical: true,
                        verticalSwiping : true
                      }
                    }
                    
                  ]


            });
        }
    });
    </script>
    <?php
    return ob_get_clean();
});


/*
 * Display reviews slider under product gallery 
 */
// add_action('woocommerce_before_single_product_summary' , function(){
//     echo do_shortcode('[rfr_etsy_slider]');
// } , 90);

  
add_action( 'woocommerce_single_product_summary', 'bbloomer_remove_shoptimizer_meta', 1 );
 
function bbloomer_remove_shoptimizer_meta() {
   remove_action( 'woocommerce_single_product_summary', 'shoptimizer_product_content_wrapper_end', 60 );
}
 
add_action( 'woocommerce_single_product_summary', 'bbloomer_add_below_prod_gallery', 61 );
 
function bbloomer_add_below_prod_gallery() {
   echo '</div>';
   echo '<div class="woocommerce-product-gallery" style="clear:left">';
   echo '<div class="rfr-slider-reviews-container">'.do_shortcode('[rfr_etsy_slider]').'</div>';
}
