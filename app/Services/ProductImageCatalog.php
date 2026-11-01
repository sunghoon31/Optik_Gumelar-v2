<?php

namespace App\Services;

class ProductImageCatalog
{
    private const IMAGES = [
        'frame' => [
            'Classic Round TR90' => 'Classic Round TR90.jpeg',
            'Cat Eye Acetate' => 'Cat-Eye Glasses PF1357.jpeg',
            'Kids Flexible Frame' => 'Kids Eye.jpeg',
            'Titanium Rimless' => 'Titanium Rimless.jpeg',
            'Vintage Square Metal' => 'Vintage Square Metal.jpeg',
            'Reading Glasses Basic' => 'Reading Glasses Basic.jpeg',
            'Urban Rectangle Acetate' => 'Urban Rectangle Acetate.jpeg',
            'Aviator Metal Classic' => 'Aviator Metal Classic.jpeg',
            'Sport Flex TR90' => 'Sport Flex TR90.jpeg',
            'Browline Retro' => 'Browline Retro.jpeg',
            'Elegant Oval Metal' => 'Elegant Oval Metal.jpeg',
            'Oversized Square Acetate' => 'Oversized Square Acetate.jpeg',
            'Butterfly Lightweight' => 'Butterfly Lightweight.jpeg',
            'Slim Cat Eye Metal' => 'Slim Cat Eye Metal.jpeg',
            'Kids Colorful TR90' => 'Kids Colorful TR90.jpeg',
            'Kids Round Flexible' => 'Kids Round Flexible.jpeg',
            'Kids Square Silicone' => 'Kids Square Silicone.jpeg',
            'Reading Glasses Metal Slim' => 'Reading Glasses Metal Slim.jpeg',
            'Reading Glasses Foldable' => 'Reading Glasses Foldable.jpeg',
            'Reading Glasses Half Frame' => 'Reading Glasses Half Frame.jpeg',
        ],
        'lens' => [
            'Single Vision Standard' => 'Single Vision Standard.jpeg',
            'Anti Radiasi Blue Light' => 'Anti Radiasi Blue Light.jpeg',
            'Photochromic (Transisi)' => 'Photochromic (Transisi).jpeg',
            'Progressive Multifocal' => 'Progressive Multifocal.jpeg',
            'Soft Contact Lens Bening' => 'Soft Contact Lens Bening.jpeg',
            'Contact Lens Silicone Hydrogel' => 'Contact Lens Silicone Hydrogel.jpeg',
            'Lapisan Anti Air & Minyak' => 'Lapisan Anti Air & Minyak.jpeg',
        ],
        'accessory' => [
            'Hard Case Kacamata' => 'Hard Case Kacamata.jpeg',
            'Pouch Kacamata' => 'Pouch Kacamata.jpeg',
            'Kain Lap Mikrofiber' => 'Kain Lap Mikrofiber.jpeg',
            'Tali Kacamata' => 'Tali Kacamata.jpeg',
            'Cairan Pembersih Lensa' => 'Cairan Pembersih Lensa.jpeg',
            'Obeng Mini Kacamata' => 'Obeng Mini Kacamata.jpeg',
        ],
    ];

    public static function pathFor(string $type, string $name): ?string
    {
        $image = self::IMAGES[$type][$name] ?? null;

        return $image && is_file(public_path($image)) ? $image : null;
    }
}
