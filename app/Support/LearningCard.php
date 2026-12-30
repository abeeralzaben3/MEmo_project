<?php

namespace App\Support;

final class LearningCard
{
    public static function fromTask(array $task): array
    {
        $external = $task['external_activity'];
        $activity = $task['activity'];
        $content = $activity['content_json'] ?? [];

        return self::make(
            title: $external['title'] ?? $activity['title'],
            type: $external['type'] ?? ($activity['template_key'] === 'choice' ? 'game' : ($activity['template_key'] ?? 'activity')),
            level: $external['difficulty'] ?? $task['level']['difficulty'] ?? null,
            description: $external['description'] ?? $activity['description'] ?? null,
            goal: $task['goal']['title'] ?? $external['learning_goal'] ?? $activity['domain'] ?? null,
            instructions: $task['instructions'],
            url: $external['url'] ?? $content['launch_url'] ?? null,
            cover: $external['cover'] ?? null,
            domain: $activity['domain'] ?? null,
        );
    }

    public static function topic(string $title): ?string
    {
        foreach ([
            'difference'=>'difference|odd one out|الفروق|الفروقات|الفرق|الاختلاف|المختلف',
            'counting'=>'math|number|count|حساب|رياضيات|أرقام|ارقام|الأعداد|العدّ',
            'art'=>'\\barts?\\b|colo[u]?r|paint|ألوان|الوان|رسم',
            'shapes'=>'shape|pattern|شكل|أشكال|اشكال|أنماط|انماط',
            'letters'=>'alphabet|letter|language|حروف|لغة',
            'reading'=>'vocabulary|reading|book|قراءة|مفردات',
            'geography'=>'social studies|geography|globe|world map|جغرافيا|العالم|اجتماعيات',
            'music'=>'audio|listen|auditory|music|سمع|صوت|موسيقى',
            'memory'=>'think|logic|memory|recall|attention|match|تفكير|ذاكرة|انتباه|مطابقة',
            'science'=>'science|nature|علوم|طبيعة',
        ] as $topic => $pattern) {
            if (preg_match("/($pattern)/iu", $title)) return $topic;
        }
        return null;
    }

    public static function iconPath(string $icon): string
    {
        $folder = in_array($icon, ['audio', 'worksheet', 'video'], true) ? 'child-fluent' : 'learning';
        return "images/$folder/$icon.png";
    }

    public static function make(string $title, string $type, ?string $level = null, ?string $description = null, ?string $goal = null, ?string $instructions = null, ?string $url = null, ?string $domain = null, ?string $cover = null): array
    {
        $topic = self::topic($title) ?? self::topic($domain ?? '');
        [$tone, $icon] = match ($topic) {
            'difference' => ['blue', 'find'],
            'counting' => ['peach', 'math'],
            'art' => ['lavender', 'palette'],
            'shapes' => ['mint', 'shapes'],
            'science' => ['mint', 'science'],
            'geography' => ['blue', 'globe'],
            'reading', 'letters' => ['blue', 'book'],
            'music' => ['blue', 'audio'],
            'memory' => ['lavender', 'memory'],
            default => match ($type) {
                'video' => ['lavender', 'video'],
                'worksheet' => ['mint', 'worksheet'],
                'game' => ['blue', 'game'],
                default => ['blue', 'book'],
            },
        };

        $type = ucfirst(str_replace('_', ' ', $type));
        $level = $level ? ucfirst($level) : null;

        return compact('cover', 'title', 'type', 'level', 'description', 'goal', 'instructions', 'url', 'tone', 'icon');
    }
}

