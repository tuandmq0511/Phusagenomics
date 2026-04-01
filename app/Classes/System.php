<?php
namespace App\Classes;

class System{

    public function config(){
        $data['homepage'] = [
            'label' => __('content.configuration.system.homepage.label'),
            'description' => __('content.configuration.system.homepage.description'),
            'value' => [
                'company' => ['type' => 'text', 'label' => __('content.configuration.system.homepage.company')],
                'brand' => ['type' => 'text', 'label' => __('content.configuration.system.homepage.brand')],
                'slogan' => ['type' => 'text', 'label' => __('content.configuration.system.homepage.slogan')],
                'logo' => ['type' => 'images', 'label' => __('content.configuration.system.homepage.logo'), 'title' => __('content.configuration.system.homepage.upload_logo_hint')],
                'favicon' => ['type' => 'images', 'label' => __('content.configuration.system.homepage.favicon'), 'title' => __('content.configuration.system.homepage.upload_logo_hint')],
                'copyright' => ['type' => 'text', 'label' => __('content.configuration.system.homepage.copyright')],
                'website' => [
                    'type' => 'select', 
                    'label' => __('content.configuration.system.homepage.website_status'),
                    'option' => [
                        'open' => __('content.configuration.system.homepage.website_open'),
                        'close' => __('content.configuration.system.homepage.website_close')
                    ]
                ],
                'short_intro' => ['type' => 'editor', 'label' => __('content.configuration.system.homepage.short_intro')],
            ]
        ];

        $data['contact'] = [
            'label' => __('content.configuration.system.contact.label'),
            'description' => __('content.configuration.system.contact.description'),
            'value' => [
                'office' => ['type' => 'text', 'label' => __('content.configuration.system.contact.office')],
                'address' => ['type' => 'text', 'label' => __('content.configuration.system.contact.address')],
                'hotline' => ['type' => 'text', 'label' => __('content.configuration.system.contact.hotline')],
                'technical_phone' => ['type' => 'text', 'label' => __('content.configuration.system.contact.technical_phone')],
                'sell_phone' => ['type' => 'text', 'label' => __('content.configuration.system.contact.sell_phone')],
                'phone' => ['type' => 'text', 'label' => __('content.configuration.system.contact.phone')],
                'fax' => ['type' => 'text', 'label' => __('content.configuration.system.contact.fax')],
                'email' => ['type' => 'text', 'label' => __('content.configuration.system.contact.email')],
                // 'tax' => ['type' => 'text', 'label' => 'Mã số thuế'],
                'website' => ['type' => 'text', 'label' => __('content.configuration.system.contact.website')],
                'working_hours' => ['type' => 'textarea', 'label' => __('content.configuration.system.contact.working_hours')],
                'map' => [
                    'type' => 'textarea', 
                    'label' => __('content.configuration.system.contact.map'), 
                    'link' => [
                        'text' => __('content.configuration.system.contact.map_guide'),
                        'href' => 'https://manhan.vn/hoc-website-nang-cao/huong-dan-nhung-ban-do-vao-website/',
                        'target' => '_blank'
                    ]
                ],
            ]
        ];

        $data['seo'] = [
            'label' => __('content.configuration.system.seo.label'),
            'description' => __('content.configuration.system.seo.description'),
            'value' => [
                'meta_title' => ['type' => 'text', 'label' => __('content.configuration.system.seo.meta_title')],
                'meta_keyword' => ['type' => 'text', 'label' => __('content.configuration.system.seo.meta_keyword')],
                'meta_description' => ['type' => 'textarea', 'label' => __('content.configuration.system.seo.meta_description')],
                'meta_images' => ['type' => 'images', 'label' => __('content.configuration.system.seo.meta_images')],
            ]
        ];

        $data['social'] = [
            'label' => __('content.configuration.system.social.label'),
            'description' => __('content.configuration.system.social.description'),
            'value' => [
                'facebook' => ['type' => 'text', 'label' => 'Facebook'],
                'youtube' => ['type' => 'text', 'label' => 'Youtube'],
                'twitter' => ['type' => 'text', 'label' => 'Twitter'],
                'tiktok' => ['type' => 'text', 'label' => 'Tiktok'],
                'instagram' => ['type' => 'text', 'label' => 'Instagram'],
            ]
        ];

        $data['shipping'] = [
            'label' => __('content.configuration.system.shipping.label'),
            'description' => __('content.configuration.system.shipping.description'),
            'value' => [
                'free_threshold' => [
                    'type' => 'text', 
                    'label' => __('content.configuration.system.shipping.free_threshold'),
                    'title' => __('content.configuration.system.shipping.free_threshold_hint')
                ],
                'mien_bac_standard' => [
                    'type' => 'text', 
                    'label' => __('content.configuration.system.shipping.mien_bac_standard'),
                    'title' => __('content.configuration.system.shipping.common_amount_hint')
                ],
                'mien_bac_express' => [
                    'type' => 'text', 
                    'label' => __('content.configuration.system.shipping.mien_bac_express'),
                    'title' => __('content.configuration.system.shipping.common_amount_hint')
                ],
                'mien_trung_nam_standard' => [
                    'type' => 'text', 
                    'label' => __('content.configuration.system.shipping.mien_trung_nam_standard'),
                    'title' => __('content.configuration.system.shipping.common_amount_hint')
                ],
                'mien_trung_nam_express' => [
                    'type' => 'text', 
                    'label' => __('content.configuration.system.shipping.mien_trung_nam_express'),
                    'title' => __('content.configuration.system.shipping.common_amount_hint')
                ],
            ]
        ];


        return $data;
    }
	
}
