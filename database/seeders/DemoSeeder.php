<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Subcategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            // 💰 THE CORE IAMRICHERTHANYOU WORLD
            'Rich People Problems' => [
                'Biggest Flex',
                'Most Expensive Ego',
                'Richest Person Here',
                'Money Can’t Buy Happiness',
                'Absolutely Unnecessary',
            ],

            'Internet Clout' => [
                'Richest Ragebaiter',
                'Biggest Attention Whore',
                'Clout Millionaires',
                'Internet Famous',
                'Professional Yappers',
            ],

            // 🐦 TWITTER / X
            'Twitter / X' => [
                'Richest Ragebaiter of Twitter',
                'Biggest Twitter Ego',
                'Reply Guy Royalty',
                'Most Expensive Hot Take',
                'Most Likely to Get Ratioed',
            ],

            // 👽 REDDIT
            'Reddit' => [
                'Richest Larper of Reddit',
                'Karma Millionaires',
                'Subreddit Royalty',
                'Professional Armchair Experts',
                'Most Expensive Reddit Opinion',
            ],

            // 🎥 CREATORS
            'Creators & Influencers' => [
                'Richest Influencer',
                'Biggest Creator Flex',
                'Clout Farmers',
                'Follower Flexers',
                'Microcelebrity Royalty',
            ],

            // 🧠 AI
            'AI & Artificial Intelligence' => [
                'AI Money Printers',
                'Prompt Millionaires',
                'AI Wrapper Royalty',
                'GPU Burners',
                'Most Overhyped AI',
            ],

            // 🚀 STARTUPS / SAAS
            'Startups & SaaS' => [
                'Richest Founder',
                'Indie Hacker Royalty',
                'SaaS Money Machines',
                'Founder Ego',
                'Bootstrapped & Dangerous',
            ],

            // 💼 BUSINESS
            'Business & Money' => [
                'Cash Flow Kings',
                'Business Flexers',
                'Corporate Degenerates',
                'Money Makers',
                'Richest Business Here',
            ],

            // 📣 ATTENTION
            'Marketing & Attention' => [
                'Attention Merchants',
                'Ragebait Machines',
                'Click Farmers',
                'Clout Engineers',
                'Most Expensive Attention',
            ],

            // 🪙 CRYPTO
            'Crypto & Web3' => [
                'Richest Crypto Bro',
                'Crypto Millionaires',
                'DeFi Degenerates',
                'On-Chain Flexers',
                'Exit Liquidity',
            ],

            // 👨‍💻 DEVELOPERS
            'Developers & Engineering' => [
                '10x Developers',
                'Terminal Millionaires',
                'GitHub Flexers',
                'Open Source Royalty',
                'Stack Overflow Survivors',
            ],

            // 🎨 DESIGN
            'Design & Creative' => [
                'Design Snobs',
                'Figma Royalty',
                'Pixel Perfectionists',
                'Creative Flexers',
                'Aesthetic Overlords',
            ],

            // ✍️ CONTENT
            'Writing & Content' => [
                'Professional Yappers',
                'Content Machines',
                'Newsletter Royalty',
                'Clickbait Kings',
                'Content Farm Royalty',
            ],

            // 🎮 GAMING
            'Gaming' => [
                'Gaming Millionaires',
                'Digital Degenerates',
                'Whales',
                'Rage Quitters',
                'Achievement Flexers',
            ],

            // 🌐 SOCIAL
            'Social & Communities' => [
                'Community Kings',
                'Group Chat Royalty',
                'Social Butterflies',
                'Clout Collectors',
                'Digital Socialites',
            ],

            // 👤 PERSONAL BRANDS
            'Personal Brands' => [
                'Personal Brand Gods',
                'LinkedIn Lunatics',
                'Thought Leader Royalty',
                'Self-Proclaimed Experts',
                'Professional Personalities',
            ],

            // 💼 CAREERS
            'Jobs & Careers' => [
                'Highest Paid',
                'Career Flexers',
                'Corporate Climbers',
                'CEO Wannabes',
                'Resume Warriors',
            ],

            // 🛒 ECOMMERCE
            'Ecommerce & Retail' => [
                'Ecommerce Kings',
                'Richest Store',
                'Luxury Flexers',
                'Shopping Addicts',
                'Checkout Champions',
            ],

            // 🌍 TRAVEL / LIFESTYLE
            'Travel & Lifestyle' => [
                'Travel Flexers',
                'Digital Nomads',
                'Luxury Lifestyle',
                'Rich People Things',
                'Absolutely Living the Life',
            ],

            // 🌐 DOMAINS / WEBSITES
            'Domains & Web' => [
                'Domain Hoarders',
                'Premium Domain Flex',
                'Internet Real Estate',
                'URL Millionaires',
                'Website Royalty',
            ],

            // 📰 MEDIA
            'Media & News' => [
                'Media Moguls',
                'Newsletter Kings',
                'Clickbait Royalty',
                'Professional News People',
                'Most Expensive Headline',
            ],

            // 🏠 REAL ESTATE
            'Real Estate & Property' => [
                'Property Millionaires',
                'Real Estate Flexers',
                'Land Lords',
                'Virtual Property Moguls',
                'Most Expensive Address',
            ],

            // 🎧 AUDIO
            'Music, Audio & Podcasts' => [
                'Podcast Royalty',
                'Professional Podcasters',
                'Voice Millionaires',
                'Audio Flexers',
                'Most Expensive Podcast',
            ],

            // 🧑‍🏫 EDUCATION
            'Education & Learning' => [
                'Knowledge Millionaires',
                'Course Gurus',
                'Education Royalty',
                'Academic Flexers',
                'Professional Know-It-Alls',
            ],

            // ❤️ HEALTH
            'Health & Wellness' => [
                'Fitness Flexers',
                'Wellness Gurus',
                'Gym Royalty',
                'Health Influencers',
                'Biohackers',
            ],

            // 🤝 SERVICES
            'Agencies & Services' => [
                'Agency Royalty',
                'Consulting Millionaires',
                'Dev Shop Kings',
                'Freelancer Flexers',
                'Professional Money Makers',
            ],

            // 🔐 SECURITY
            'Security & Privacy' => [
                'Security Royalty',
                'Privacy Maximalists',
                'Encryption Enjoyers',
                'Cybersecurity Flexers',
                'Paranoid Millionaires',
            ],

            // 📱 PRODUCTS / TOOLS
            'Products & Tools' => [
                'Most Useful Thing Here',
                'Most Overengineered Product',
                'Most Expensive Tool',
                'Tools People Actually Use',
                'Why Does This Cost Money?',
            ],

            // 🌀 CHAOS CATEGORY
            'Absolutely Unhinged' => [
                'Nobody Asked',
                'Why Is This Here?',
                'Most Questionable Business',
                'Pure Internet Chaos',
                'I Cannot Believe This Exists',
            ],

            // 🗑️ CATCH-ALL
            'Other' => [
                'Random Rich People',
                'Miscellaneous Flexes',
                'General Utilities',
                'Unclassified Submissions',
                'The Weird Corner',
            ],
        ];

        foreach ($data as $categoryName => $subcategories) {
            // Create the main category
            $category = Category::create([
                'name' => $categoryName,
                'slug' => Str::slug($categoryName),
            ]);

            // Loop and relate the demo subcategories
            foreach ($subcategories as $subName) {
                Subcategory::create([
                    'category_id' => $category->id,
                    'name' => $subName,
                    'slug' => Str::slug($subName),
                ]);
            }
        }
    }
}
