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

    public static function make(string $title, string $type, ?string $level = null, ?string $description = null, ?string $goal = null, ?string $instructions = null, ?string $url = null, ?string $domain = null, ?string $cover = null): array
    {
        [$tone, $icon] = match (true) {
            preg_match('/think|logic|memory|تفكير|ذاكرة/i', "$domain $title") === 1 => ['lavender', 'brain'],
            preg_match('/math|number|count|حساب|رياضيات|أرقام/i', "$domain $title") === 1 => ['peach', 'math'],
            preg_match('/art|colo[u]?r|paint/i', "$domain $title") === 1 => ['lavender', 'palette'],
            preg_match('/science|nature/i', "$domain $title") === 1 => ['mint', 'shapes'],
            $type === 'video' => ['lavender', 'video'],
            $type === 'worksheet' => ['mint', 'worksheet'],
            $type === 'game' => ['blue', 'game'],
            default => ['blue', 'book'],
        };

        $type = ucfirst(str_replace('_', ' ', $type));
        $level = $level ? ucfirst($level) : null;

        return compact('cover', 'title', 'type', 'level', 'description', 'goal', 'instructions', 'url', 'tone', 'icon');
    }
}
