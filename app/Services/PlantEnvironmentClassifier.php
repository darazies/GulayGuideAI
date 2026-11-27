<?php

namespace App\Services;

use App\Models\Plant;

class PlantEnvironmentClassifier
{
    /**
     * Classify a plant's ideal growing environment.
     *
     * This uses lightweight AI-like heuristics based on plant category,
     * species name, soil notes, and season notes. It can be extended later
     * to use an external AI service if desired.
     */
    public static function classify(Plant $plant): array
    {
        $category = strtolower($plant->category ?? '');
        $soil = strtolower($plant->soil_type_ph ?? '');
        $season = strtolower($plant->season_ph ?? '');
        $name = strtolower($plant->plant_name ?? '');

        $indoorKeywords = [
            'herb', 'spice', 'mint', 'basil', 'oregano', 'thyme', 'rosemary',
            'parsley', 'cilantro', 'chives', 'lettuce', 'spinach', 'salad',
            'container', 'potted', 'balcony', 'windowsill', 'houseplant',
        ];

        $outdoorKeywords = [
            'root', 'tuber', 'fruit', 'legume', 'vine', 'tomato', 'eggplant',
            'okra', 'carrot', 'potato', 'sweet potato', 'cucumber', 'peanut',
            'watermelon', 'melon', 'corn', 'radish', 'ginger', 'taro', 'yam',
            'cabbage', 'broccoli', 'cauliflower', 'garden', 'field', 'sun',
        ];

        $scoreIndoor = 0.0;
        $scoreOutdoor = 0.0;

        if (str_contains($category, 'herb')) {
            $scoreIndoor += 2.0;
        }

        if (str_contains($category, 'leafy')) {
            $scoreIndoor += 1.0;
            $scoreOutdoor += 0.75;
        }

        if (str_contains($category, 'cabbage')) {
            $scoreOutdoor += 1.0;
        }

        if (str_contains($category, 'root') || str_contains($category, 'tuber') || str_contains($category, 'fruit') || str_contains($category, 'legume')) {
            $scoreOutdoor += 1.5;
        }

        if (str_contains($soil, 'well-drained') || str_contains($soil, 'loamy') || str_contains($soil, 'sandy')) {
            $scoreIndoor += 0.5;
        }

        if (str_contains($soil, 'deep') || str_contains($soil, 'rich') || str_contains($soil, 'clay')) {
            $scoreOutdoor += 0.5;
        }

        if (str_contains($season, 'year-round')) {
            $scoreIndoor += 0.5;
            $scoreOutdoor += 0.5;
        }

        if (str_contains($season, 'dry') || str_contains($season, 'summer') || str_contains($season, 'hot')) {
            $scoreOutdoor += 0.3;
        }

        if (str_contains($season, 'rainy') || str_contains($season, 'wet') || str_contains($season, 'monsoon')) {
            $scoreOutdoor += 0.3;
        }

        foreach ($indoorKeywords as $keyword) {
            if (str_contains($name, $keyword) || str_contains($category, $keyword) || str_contains($soil, $keyword) || str_contains($season, $keyword)) {
                $scoreIndoor += 1.0;
            }
        }

        foreach ($outdoorKeywords as $keyword) {
            if (str_contains($name, $keyword) || str_contains($category, $keyword) || str_contains($soil, $keyword) || str_contains($season, $keyword)) {
                $scoreOutdoor += 1.0;
            }
        }

        if ($scoreIndoor > $scoreOutdoor + 0.75) {
            return [
                'environment' => 'Indoor',
                'note' => 'Best for containers, pots, and protected indoor growing with bright light.',
            ];
        }

        if ($scoreOutdoor > $scoreIndoor + 0.75) {
            return [
                'environment' => 'Outdoor',
                'note' => 'Best for open garden beds, outdoor plots, and sun-exposed planting.',
            ];
        }

        return [
            'environment' => 'Indoor / Outdoor',
            'note' => 'Adaptable to both container and garden planting when light and watering are managed.',
        ];
    }
}
