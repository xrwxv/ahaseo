<?php
class AHA_SEO_Local_SEO {
    private static $instance = null;

    public static function init() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('wp_head', [$this, 'output_local_schema'], 6);
    }

    public function output_local_schema() {
        $schema = self::get_schema();
        if ($schema) {
            echo '<script type="application/ld+json">' . wp_json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>' . "
";
        }
    }

    public static function get_schema() {
        if (!get_option('ahaseo_local_enabled')) return null;

        $business_name = get_option('ahaseo_local_business_name');
        if (empty($business_name)) return null;

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => get_option('ahaseo_local_business_type', 'LocalBusiness'),
            'name' => $business_name,
            'url' => home_url('/')
        ];

        $address = get_option('ahaseo_local_address');
        if ($address) {
            $schema['address'] = [
                '@type' => 'PostalAddress',
                'streetAddress' => $address
            ];
        }

        $phone = get_option('ahaseo_local_phone');
        if ($phone) $schema['telephone'] = $phone;

        $email = get_option('ahaseo_local_email');
        if ($email) $schema['email'] = $email;

        $lat = get_option('ahaseo_local_latitude');
        $long = get_option('ahaseo_local_longitude');
        if ($lat && $long) {
            $schema['geo'] = [
                '@type' => 'GeoCoordinates',
                'latitude' => $lat,
                'longitude' => $long
            ];
        }

        $hours = get_option('ahaseo_local_opening_hours');
        if ($hours) {
            $schema['openingHoursSpecification'] = $this->parse_opening_hours($hours);
        }

        $price_range = get_option('ahaseo_local_price_range');
        if ($price_range) $schema['priceRange'] = $price_range;

        return $schema;
    }

    private function parse_opening_hours($hours_string) {
        $specs = [];
        $parts = explode(',', $hours_string);

        foreach ($parts as $part) {
            $part = trim($part);
            if (preg_match('/([A-Za-z-]+)\s+([0-9:]+)-([0-9:]+)/', $part, $matches)) {
                $specs[] = [
                    '@type' => 'OpeningHoursSpecification',
                    'dayOfWeek' => $matches[1],
                    'opens' => $matches[2],
                    'closes' => $matches[3]
                ];
            }
        }

        return $specs;
    }
}
