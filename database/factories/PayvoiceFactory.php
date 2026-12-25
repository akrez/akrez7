<?php

namespace Database\Factories;

use App\Models\Payvoice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Payvoice>
 */
class PayvoiceFactory extends Factory
{
    protected $model = Payvoice::class;

    public function definition(): array
    {
        $devices = ['desktop', 'phone', 'tablet'];
        $platforms = ['Windows', 'Linux', 'iOS', 'Android', 'macOS'];
        $browsers = ['Chrome', 'Firefox', 'Safari', 'Edge', 'Opera'];
        $robots = ['Googlebot', 'Bingbot', 'YandexBot', 'AhrefsBot'];

        $isRobot = fake()->boolean(20);

        return [
            'blog_id' => 1,
            'ip' => fake()->ipv4(),
            'method' => fake()->randomElement(['GET', 'POST']),
            'controller' => 'App\\Http\\Controllers\\SiteController@index',
            'useragent_device' => $isRobot ? null : fake()->randomElement($devices),
            'useragent_platform' => $isRobot ? null : fake()->randomElement($platforms),
            'useragent_browser' => $isRobot ? null : fake()->randomElement($browsers),
            'useragent_robot' => $isRobot ? fake()->randomElement($robots) : null,
            'useragent' => fake()->userAgent(),
            'created_at' => fake()->dateTimeBetween('-29 days', 'now'),
            'updated_at' => now(),
        ];
    }
}
