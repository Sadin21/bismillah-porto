<?php

namespace App\Services;

class PortfolioService
{
    /**
     * Get about information.
     *
     * @return array
     */
    public function getAbout(): array
    {
        // Mock data for Phase 1. Will be replaced by Markdown parsing in Phase 2.
        return [
            'name' => 'John Doe',
            'role' => 'Fullstack Developer',
            'summary' => 'Experienced developer with a passion for building scalable web applications.'
        ];
    }

    /**
     * Get projects.
     *
     * @return array
     */
    public function getProjects(): array
    {
        return [
            [
                'id' => 1,
                'title' => 'AI Portfolio',
                'description' => 'A portfolio website powered by AI.',
                'technologies' => ['Laravel', 'React', 'Gemini AI']
            ],
            [
                'id' => 2,
                'title' => 'E-commerce Platform',
                'description' => 'A full-featured e-commerce platform.',
                'technologies' => ['Laravel', 'Vue.js', 'MySQL']
            ]
        ];
    }

    /**
     * Get skills.
     *
     * @return array
     */
    public function getSkills(): array
    {
        return [
            'backend' => ['Laravel', 'PHP', 'MySQL', 'PostgreSQL'],
            'frontend' => ['React', 'Vue.js', 'Tailwind CSS'],
            'tools' => ['Git', 'Docker', 'Postman']
        ];
    }

    /**
     * Get experience.
     *
     * @return array
     */
    public function getExperience(): array
    {
        return [
            [
                'id' => 1,
                'company' => 'Tech Corp',
                'position' => 'Senior Developer',
                'start_date' => '2020-01-01',
                'end_date' => 'Present',
                'description' => 'Leading the backend development team.'
            ],
            [
                'id' => 2,
                'company' => 'Web Solutions',
                'position' => 'Web Developer',
                'start_date' => '2018-01-01',
                'end_date' => '2019-12-31',
                'description' => 'Developed and maintained various client websites.'
            ]
        ];
    }
}
