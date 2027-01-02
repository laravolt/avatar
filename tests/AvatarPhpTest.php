<?php

namespace Laravolt\Avatar\Test;

use InvalidArgumentException;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use stdClass;

class AvatarPhpTest extends \PHPUnit\Framework\TestCase
{
    #[Test]
    public function it_can_override_attributes_when_instantiated()
    {
        $config = [
            'ascii' => false,
            'shape' => 'circle',
            'width' => 200,
            'height' => 200,
            'chars' => 2,
            'fontSize' => 48,
            'fonts' => ['arial.ttf'],
            'foregrounds' => ['#FFFFFF'],
            'backgrounds' => ['#000000'],
            'border' => ['size' => 1, 'color' => '#999999', 'radius' => 15],
        ];

        $avatar = new \Laravolt\Avatar\Avatar($config);

        $this->assertEquals(2, $avatar->getAttribute('chars'));
        $this->assertEquals('circle', $avatar->getAttribute('shape'));
        $this->assertEquals(200, $avatar->getAttribute('width'));
        $this->assertEquals(200, $avatar->getAttribute('height'));
        $this->assertEquals(['#000000'], $avatar->getAttribute('availableBackgrounds'));
        $this->assertEquals(['#FFFFFF'], $avatar->getAttribute('availableForegrounds'));
        $this->assertEquals(['arial.ttf'], $avatar->getAttribute('fonts'));
        $this->assertEquals(48, $avatar->getAttribute('fontSize'));
        $this->assertEquals(1, $avatar->getAttribute('borderSize'));
        $this->assertEquals('#999999', $avatar->getAttribute('borderColor'));
        $this->assertEquals(15, $avatar->getAttribute('borderRadius'));
        $this->assertEquals(false, $avatar->getAttribute('ascii'));
    }

    #[Test]
    public function it_can_override_attributes_after_set_name()
    {
        $config = ['backgrounds' => ['#000000', '#111111'], 'foregrounds' => ['#EEEEEE', '#FFFFFF']];

        $avatar = new \Laravolt\Avatar\Avatar($config);
        $avatar->create('A');

        $this->assertEquals('#FFFFFF', $avatar->getAttribute('foreground'));
    }

    #[Test]
    public function it_has_correct_random_background()
    {
        $config = [
            'foregrounds' => ['#000000', '#111111'],
            'backgrounds' => ['#111111', '#000000'],
        ];

        $avatar = new \Laravolt\Avatar\Avatar($config);
        $name = 'A';
        $avatar->create($name)->buildAvatar();

        $this->assertEquals('#000000', $avatar->getAttribute('background'));
        $this->assertEquals('#111111', $avatar->getAttribute('foreground'));
    }

    #[Test]
    public function it_has_different_random_background()
    {
        $config = [
            'backgrounds' => ['#000000', '#111111'],
        ];

        $name1 = 'AA';
        $name2 = 'AAA';

        $avatar1 = new \Laravolt\Avatar\Avatar($config);
        $avatar1->create($name1)->buildAvatar();

        $avatar2 = new \Laravolt\Avatar\Avatar($config);
        $avatar2->create($name2)->buildAvatar();

        $this->assertEquals('#000000', $avatar1->getAttribute('background'));
        $this->assertEquals('#111111', $avatar2->getAttribute('background'));
    }

    #[Test]
    public function it_can_resolve_random_themes_and_then_overrides()
    {
        $config = [
            'theme' => '*',
            'themes' => [
                'dark' => [
                    'backgrounds' => ['#000000', '#111111'],
                    'foregrounds' => ['#EEEEEE', '#FFFFFF'],
                ],
                'light' => [
                    'backgrounds' => ['#FFFFFF', '#EEEEEE'],
                    'foregrounds' => ['#000000', '#111111'],
                ],
            ],
        ];

        $name1 = 'Bay';

        $avatar1 = new \Laravolt\Avatar\Avatar($config);
        $avatar1->create($name1)->buildAvatar();

        $this->assertEquals('#000000', $avatar1->getAttribute('background'));
        $this->assertEquals('#EEEEEE', $avatar1->getAttribute('foreground'));

        $avatar1->setTheme('light')->buildAvatar();
        $this->assertEquals('#FFFFFF', $avatar1->getAttribute('background'));
        $this->assertEquals('#000000', $avatar1->getAttribute('foreground'));
    }

    #[Test]
    public function it_can_handle_invalid_theme()
    {
        $config = [
            'foregrounds' => ['#000000', '#111111'],
            'backgrounds' => ['#111111', '#000000'],
        ];

        $avatar = new \Laravolt\Avatar\Avatar($config);
        $name = 'A';
        $avatar->create($name)->setTheme('zombie')->buildAvatar();

        $this->assertEquals('#000000', $avatar->getAttribute('background'));
        $this->assertEquals('#111111', $avatar->getAttribute('foreground'));

        $avatar->setTheme(new stdClass)->buildAvatar();
        $avatar->setTheme(['satu', 'dua'])->buildAvatar();
    }

    #[Test]
    public function it_can_create_initials_from_name()
    {
        $avatar = new \Laravolt\Avatar\Avatar;
        $avatar->create('Bayu Hendra')->buildAvatar();

        $this->assertEquals('Bayu Hendra', $avatar->getAttribute('name'));
        $this->assertEquals('BH', $avatar->getAttribute('initials'));
    }

    #[Test]
    public function it_can_set_chars_length()
    {
        $avatar = new \Laravolt\Avatar\Avatar;

        $avatar->create('Bayu Hendra Winata')->setChars(1)->buildAvatar();
        $this->assertEquals('B', $avatar->getAttribute('initials'));

        $avatar->create('Bayu Hendra Winata')->setChars(3)->buildAvatar();
        $this->assertEquals('BHW', $avatar->getAttribute('initials'));
    }

    #[Test]
    public function it_accept_valid_font_file()
    {
        $font = __DIR__.'/fonts/rockwell.ttf';

        $avatar = new \Laravolt\Avatar\Avatar;
        $avatar->setFont($font);

        $this->assertEquals($font, $avatar->getAttribute('font'));
    }

    #[Test]
    public function it_cannot_accept_invalid_font_file()
    {
        $font = __DIR__.'/fonts/invalid-font.ttf';

        $avatar = new \Laravolt\Avatar\Avatar;
        $avatar->setFont($font);

        $this->assertNotEquals($font, $avatar->getAttribute('font'));
    }

    #[Test]
    public function it_can_generate_base64()
    {
        $avatar = new \Laravolt\Avatar\Avatar;
        $result = (string) $avatar->create('Citra')->setDimension(5, 5)->toBase64();

        $this->assertValidPngDataUri($result, 5, 5);
    }

    #[Test]
    public function it_can_generate_base64_from_cache()
    {
        $cachedAvatar = 'data:image/png;base64,iVBO';

        $cache = Mockery::mock('Illuminate\Contracts\Cache\Repository');
        $cache->shouldReceive('get')->andReturn($cachedAvatar);

        $avatar = new \Laravolt\Avatar\Avatar([], $cache);
        $result = (string) $avatar->create('Citra')->setDimension(5, 5)->toBase64();

        $this->assertEquals($cachedAvatar, $result);
    }

    #[Test]
    public function it_caches_the_base64_avatar_as_a_plain_string()
    {
        $stored = [];

        $cache = Mockery::mock('Illuminate\Contracts\Cache\Repository');
        $cache->shouldReceive('get')->andReturn(null);
        $cache->shouldReceive('put')->andReturnUsing(function ($key, $value) use (&$stored) {
            $stored[] = $value;

            return true;
        });

        $avatar = new \Laravolt\Avatar\Avatar([], $cache);
        $result = $avatar->create('Citra')->setDimension(5, 5)->toBase64();

        $this->assertCount(1, $stored);
        $this->assertIsString($stored[0]);
        $this->assertSame($result, $stored[0]);
    }

    #[Test]
    public function it_regenerates_when_the_cached_value_is_not_a_string()
    {
        // What a cached object becomes when the cache refuses to unserialize classes.
        $class = 'Intervention\\Image\\DataUri';
        $incomplete = unserialize('O:'.strlen($class).':"'.$class.'":0:{}', ['allowed_classes' => false]);
        $this->assertInstanceOf(\__PHP_Incomplete_Class::class, $incomplete);

        $cache = Mockery::mock('Illuminate\Contracts\Cache\Repository');
        $cache->shouldReceive('get')->andReturn($incomplete);
        $cache->shouldReceive('put')->once();

        $avatar = new \Laravolt\Avatar\Avatar([], $cache);
        $result = $avatar->create('Citra')->setDimension(5, 5)->toBase64();

        $this->assertValidPngDataUri($result, 5, 5);
    }

    #[Test]
    public function it_uses_distinct_cache_keys_for_different_names()
    {
        $keys = [];

        $cache = Mockery::mock('Illuminate\Contracts\Cache\Repository');
        $cache->shouldReceive('get')->andReturnUsing(function ($key) use (&$keys) {
            $keys[] = $key;

            return null;
        });
        $cache->shouldReceive('forever');
        $cache->shouldReceive('put');

        $avatar = new \Laravolt\Avatar\Avatar([], $cache);
        $avatar->create('Citra')->setDimension(5, 5)->toBase64();
        $avatar->create('Rama')->setDimension(5, 5)->toBase64();

        $this->assertCount(2, $keys);
        $this->assertNotEquals($keys[0], $keys[1]);
    }

    #[Test]
    public function it_can_generate_file()
    {
        $file = __DIR__.'/avatar.png';

        $avatar = new \Laravolt\Avatar\Avatar;
        $avatar->create('Citra')->setDimension(5, 5)->save($file);

        $this->assertFileExists($file);

        unlink($file);
    }

    #[Test]
    public function it_can_generate_circle_svg()
    {
        $expected = '<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" viewBox="0 0 100 100">';
        $expected .= '<circle cx="50" cy="50" r="45" stroke="yellow" stroke-width="10" fill="red" />';
        $expected .= '<text font-size="24" fill="white" x="50%" y="50%" dy=".1em" style="line-height:1" alignment-baseline="middle" text-anchor="middle" dominant-baseline="central">AB</text>';
        $expected .= '</svg>';

        $avatar = new \Laravolt\Avatar\Avatar;
        $svg = $avatar->create('Andi Budiman')
            ->setShape('circle')
            ->setFontSize(24)
            ->setDimension(100, 100)
            ->setForeground('white')
            ->setBorder(10, 'yellow')
            ->setBackground('red')
            ->toSvg();

        $this->assertEquals($expected, $svg);
    }

    #[Test]
    public function it_can_generate_rectangle_svg()
    {
        $expected = '<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" viewBox="0 0 100 100">';
        $expected .= '<rect x="5" y="5" width="90" height="90" stroke="yellow" stroke-width="10" rx="15" fill="red" />';
        $expected .= '<text font-size="24" fill="white" x="50%" y="50%" dy=".1em" style="line-height:1" alignment-baseline="middle" text-anchor="middle" dominant-baseline="central">AB</text>';
        $expected .= '</svg>';

        $avatar = new \Laravolt\Avatar\Avatar;
        $svg = $avatar->create('Andi Budiman')
            ->setShape('square')
            ->setFontSize(24)
            ->setDimension(100, 100)
            ->setForeground('white')
            ->setBorder(10, 'yellow')
            ->setBorderRadius(15)
            ->setBackground('red')
            ->toSvg();

        $this->assertEquals($expected, $svg);
    }

    #[Test]
    public function it_uses_both_dimensions_for_the_svg_shape()
    {
        $avatar = (new \Laravolt\Avatar\Avatar)->create('Andi Budiman')->setBorder(10, 'yellow');

        $avatar->setDimension(100, 200);
        $this->assertStringContainsString('<rect x="5" y="5" width="90" height="190"', $avatar->setShape('square')->toSvg());
        $this->assertStringContainsString('<circle cx="50" cy="100" r="45"', $avatar->setShape('circle')->toSvg());

        $avatar->setDimension(200, 100);
        $this->assertStringContainsString('<rect x="5" y="5" width="190" height="90"', $avatar->setShape('square')->toSvg());
        $this->assertStringContainsString('<circle cx="100" cy="50" r="45"', $avatar->setShape('circle')->toSvg());
    }

    #[Test]
    public function it_can_generate_responsive_svg()
    {
        $expected = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100">';
        $expected .= '<rect x="5" y="5" width="90" height="90" stroke="yellow" stroke-width="10" rx="15" fill="red" />';
        $expected .= '<text font-size="24" fill="white" x="50%" y="50%" dy=".1em" style="line-height:1" alignment-baseline="middle" text-anchor="middle" dominant-baseline="central">AB</text>';
        $expected .= '</svg>';

        $avatar = new \Laravolt\Avatar\Avatar;
        $svg = $avatar->create('Andi Budiman')
            ->setShape('square')
            ->setFontSize(24)
            ->setDimension(100, 100)
            ->setForeground('white')
            ->setBorder(10, 'yellow')
            ->setBorderRadius(15)
            ->setBackground('red')
            ->setResponsive(true)
            ->toSvg();

        $this->assertEquals($expected, $svg);
    }

    #[Test]
    public function it_can_generate_svg_with_custom_font_family()
    {
        $expected = '<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" viewBox="0 0 100 100">';
        $expected .= '<circle cx="50" cy="50" r="45" stroke="yellow" stroke-width="10" fill="red" />';
        $expected .= '<text font-size="24" font-family="Lato" fill="white" x="50%" y="50%" dy=".1em" style="line-height:1" alignment-baseline="middle" text-anchor="middle" dominant-baseline="central">AB</text>';
        $expected .= '</svg>';

        $avatar = new \Laravolt\Avatar\Avatar;
        $svg = $avatar->create('Andi Budiman')
            ->setShape('circle')
            ->setFontSize(24)
            ->setFontFamily('Lato')
            ->setDimension(100, 100)
            ->setForeground('white')
            ->setBorder(10, 'yellow')
            ->setBackground('red')
            ->toSvg();

        $this->assertEquals($expected, $svg);
    }

    #[Test]
    public function it_can_use_the_foreground_color_for_the_svg_border()
    {
        $expected = '<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" viewBox="0 0 100 100">';
        $expected .= '<circle cx="50" cy="50" r="45" stroke="green" stroke-width="10" fill="red" />';
        $expected .= '<text font-size="24" fill="green" x="50%" y="50%" dy=".1em" style="line-height:1" alignment-baseline="middle" text-anchor="middle" dominant-baseline="central">AB</text>';
        $expected .= '</svg>';

        $avatar = new \Laravolt\Avatar\Avatar(['border' => ['size' => 10, 'color' => 'foreground']]);
        $svg = $avatar->create('Andi Budiman')
            ->setShape('circle')
            ->setFontSize(24)
            ->setDimension(100, 100)
            ->setForeground('green')
            ->setBackground('red')
            ->toSvg();

        $this->assertEquals($expected, $svg);
    }

    #[Test]
    public function it_can_use_the_background_color_for_the_svg_border()
    {
        $expected = '<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" viewBox="0 0 100 100">';
        $expected .= '<circle cx="50" cy="50" r="45" stroke="red" stroke-width="10" fill="red" />';
        $expected .= '<text font-size="24" fill="green" x="50%" y="50%" dy=".1em" style="line-height:1" alignment-baseline="middle" text-anchor="middle" dominant-baseline="central">AB</text>';
        $expected .= '</svg>';

        $avatar = new \Laravolt\Avatar\Avatar(['border' => ['size' => 10, 'color' => 'background']]);
        $svg = $avatar->create('Andi Budiman')
            ->setShape('circle')
            ->setFontSize(24)
            ->setDimension(100, 100)
            ->setForeground('green')
            ->setBackground('red')
            ->toSvg();

        $this->assertEquals($expected, $svg);
    }

    #[Test]
    public function it_escapes_quotes_in_svg_attribute_values()
    {
        $svg = (new \Laravolt\Avatar\Avatar)->create('Andi Budiman')
            ->setShape('square')
            ->setBackground('#000" data-x="1')
            ->setForeground('#fff')
            ->setFontFamily('Inter" data-y="2')
            ->toSvg();

        $this->assertStringContainsString('fill="#000&quot; data-x=&quot;1"', $svg);
        $this->assertStringContainsString('font-family="Inter&quot; data-y=&quot;2"', $svg);
        $this->assertStringNotContainsString('data-x="1"', $svg);
    }

    #[Test]
    public function it_can_handle_html_entities()
    {
        $expected = '<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" viewBox="0 0 100 100">';
        $expected .= '<circle cx="50" cy="50" r="45" stroke="yellow" stroke-width="10" fill="red" />';
        $expected .= '<text font-size="24" fill="white" x="50%" y="50%" dy=".1em" style="line-height:1" alignment-baseline="middle" text-anchor="middle" dominant-baseline="central">A&amp;</text>';
        $expected .= '</svg>';

        $avatar = new \Laravolt\Avatar\Avatar;
        $svg = $avatar->create('Andi & Budiman')
            ->setShape('circle')
            ->setFontSize(24)
            ->setDimension(100, 100)
            ->setForeground('white')
            ->setBorder(10, 'yellow')
            ->setBackground('red')
            ->toSvg();

        $this->assertEquals($expected, $svg);
    }

    #[Test]
    public function it_can_generate_gravatar()
    {
        $expected = 'https://www.gravatar.com/avatar/db6f5ab11fb203026beb0e298930cc5a07080022e7cbb4c597b97321585df61b?s=88';

        $avatar = new \Laravolt\Avatar\Avatar;
        $url = $avatar
            ->setDimension(88)
            ->create('uyab.exe@gmail.com')
            ->toGravatar();

        $this->assertEquals($expected, $url);
    }

    #[Test]
    public function it_can_generate_gravatar_with_size()
    {
        $expected = 'https://www.gravatar.com/avatar/db6f5ab11fb203026beb0e298930cc5a07080022e7cbb4c597b97321585df61b?s=100';

        $avatar = new \Laravolt\Avatar\Avatar;
        $url = $avatar->create('uyab.exe@gmail.com')
            ->setDimension(100)
            ->toGravatar();

        $this->assertEquals($expected, $url);
    }

    #[Test]
    public function it_can_generate_gravatar_with_default()
    {
        $expected = 'https://www.gravatar.com/avatar/db6f5ab11fb203026beb0e298930cc5a07080022e7cbb4c597b97321585df61b?d=identicon&s=100';

        $avatar = new \Laravolt\Avatar\Avatar;
        $url = $avatar->create('uyab.exe@gmail.com')
            ->setDimension(100)
            ->toGravatar(['d' => 'identicon']);

        $this->assertEquals($expected, $url);
    }

    #[Test]
    public function it_can_generate_gravatar_with_default_and_rating()
    {
        $expected = 'https://www.gravatar.com/avatar/db6f5ab11fb203026beb0e298930cc5a07080022e7cbb4c597b97321585df61b?d=identicon&r=pg&s=100';

        $avatar = new \Laravolt\Avatar\Avatar;
        $url = $avatar->create('uyab.exe@gmail.com')
            ->setDimension(100)
            ->toGravatar(['d' => 'identicon', 'r' => 'pg']);

        $this->assertEquals($expected, $url);
    }

    #[Test]
    public function it_can_generate_gravatar_with_size_overriden()
    {
        $expected = 'https://www.gravatar.com/avatar/db6f5ab11fb203026beb0e298930cc5a07080022e7cbb4c597b97321585df61b?s=300';

        $avatar = new \Laravolt\Avatar\Avatar;
        $url = $avatar->create('uyab.exe@gmail.com')
            ->setDimension(100)
            ->toGravatar(['s' => 300]);

        $this->assertEquals($expected, $url);
    }

    #[Test]
    public function it_can_set_background()
    {
        $hex = '#ffffff';

        $avatar = new \Laravolt\Avatar\Avatar;
        $avatar->setBackground($hex);

        $this->assertEquals($hex, $avatar->getAttribute('background'));
    }

    #[Test]
    public function it_can_set_foreground()
    {
        $hex = '#ffffff';

        $avatar = new \Laravolt\Avatar\Avatar;
        $avatar->setForeground($hex);

        $this->assertEquals($hex, $avatar->getAttribute('foreground'));
    }

    #[Test]
    public function it_can_set_dimension()
    {
        $avatar = new \Laravolt\Avatar\Avatar;

        $avatar->setDimension(4, 5);
        $this->assertEquals(4, $avatar->getAttribute('width'));
        $this->assertEquals(5, $avatar->getAttribute('height'));

        $avatar->setDimension(10);
        $this->assertEquals(10, $avatar->getAttribute('width'));
        $this->assertEquals(10, $avatar->getAttribute('height'));
    }

    #[Test]
    public function it_can_set_font_size()
    {
        $size = 12;

        $avatar = new \Laravolt\Avatar\Avatar;
        $avatar->setFontSize($size);

        $this->assertEquals($size, $avatar->getAttribute('fontSize'));
    }

    #[Test]
    public function it_can_set_font_family()
    {
        $font = 'Lato';

        $avatar = new \Laravolt\Avatar\Avatar;
        $avatar->setFontFamily($font);

        $this->assertEquals($font, $avatar->getAttribute('fontFamily'));
    }

    #[Test]
    public function it_can_set_border()
    {
        $borderSize = 1;
        $borderColors = ['#ffffff', 'foreground', 'background'];

        $avatar = new \Laravolt\Avatar\Avatar;
        foreach ($borderColors as $color) {
            $avatar->setBorder($borderSize, $color)->buildAvatar();

            $this->assertEquals($borderSize, $avatar->getAttribute('borderSize'));
            $this->assertEquals($color, $avatar->getAttribute('borderColor'));
            $this->assertEquals(0, $avatar->getAttribute('borderRadius'));
        }
    }

    #[Test]
    public function it_can_set_border_radius()
    {
        $borderSize = 1;
        $borderColors = ['#ffffff', 'foreground', 'background'];

        $avatar = new \Laravolt\Avatar\Avatar;
        foreach ($borderColors as $color) {
            $avatar->setBorder($borderSize, $color, 10)->buildAvatar();

            $this->assertEquals($borderSize, $avatar->getAttribute('borderSize'));
            $this->assertEquals($color, $avatar->getAttribute('borderColor'));
            $this->assertEquals(10, $avatar->getAttribute('borderRadius'));
        }
    }

    #[Test]
    public function it_can_accept_valid_shape()
    {
        $shapes = ['circle', 'square'];

        $avatar = new \Laravolt\Avatar\Avatar;

        foreach ($shapes as $shape) {
            $avatar->setShape($shape)->buildAvatar();
            $this->assertEquals($shape, $avatar->getAttribute('shape'));
        }
    }

    #[Test]
    public function it_throw_exception_for_invalid_shape()
    {
        $this->expectException(InvalidArgumentException::class);

        $shape = 'triangle';
        $avatar = new \Laravolt\Avatar\Avatar;
        $avatar->setShape($shape)->buildAvatar();
    }

    #[Test]
    public function it_can_get_raw_image_object()
    {
        $avatar = new \Laravolt\Avatar\Avatar;
        $imageObject = $avatar->buildAvatar()->getImageObject();

        $this->assertInstanceOf(\Intervention\Image\Image::class, $imageObject);
    }

    #[Test]
    public function it_can_get_initial()
    {
        $avatar = new \Laravolt\Avatar\Avatar;
        $avatar->create('Citra Kirana')->buildAvatar();

        $this->assertEquals('CK', $avatar->getInitial());
    }

    #[Test]
    public function it_can_cast_to_string()
    {
        $avatar = new \Laravolt\Avatar\Avatar;
        $result = $avatar->create('Citra')->setDimension(5, 5)->__toString();

        $this->assertValidPngDataUri($result, 5, 5);
    }

    #[Test]
    public function it_can_set_custom_generator()
    {
        $avatar = new \Laravolt\Avatar\Avatar;
        $avatar->setGenerator(new FooGenerator);

        $this->assertEquals('foo', $avatar->buildAvatar()->getInitial());
    }

    protected function assertValidPngDataUri(string $result, int $width, int $height): void
    {
        $prefix = 'data:image/png;base64,';
        $this->assertStringStartsWith($prefix, $result);

        $decoded = base64_decode(substr($result, strlen($prefix)), true);
        $this->assertNotFalse($decoded, 'Result is not valid base64');

        $info = getimagesizefromstring($decoded);
        $this->assertNotFalse($info, 'Result is not a valid image');
        $this->assertSame('image/png', $info['mime']);
        $this->assertSame($width, $info[0]);
        $this->assertSame($height, $info[1]);
    }
}

class FooGenerator implements \Laravolt\Avatar\Generator\GeneratorInterface
{
    public function make(?string $name, int $length = 2, bool $uppercase = false, bool $ascii = false, bool $rtl = false): string
    {
        return 'foo';
    }
}
