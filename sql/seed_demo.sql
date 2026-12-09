-- AURI Dating Platform — Synthetic Demo Seed Data
-- Contains fictional test accounts only (zero real personal information).
-- Demo login phone numbers: 0800000001 through 0800000005 (use any 6-digit OTP in demo mode).

USE `auri_dating`;

INSERT IGNORE INTO `users`
    (`id`, `phone`, `first_name`, `last_name`, `display_name`, `dob`, `gender`, `bio`, `job_title`, `education`, `pref_show_me`, `pref_age_max`, `pref_distance`, `looking_for`, `latitude`, `longitude`, `is_premium`, `is_banned`, `last_active`)
VALUES
    (1, '0800000001', 'Alex', 'Demo', 'Alex', '2001-04-15', 'Male', 'Coffee enthusiast, weekend runner, and systems thinker looking for genuine conversations.', 'Product Analyst', 'Chulalongkorn University', 'Everyone', 35, 50, 'Long-term relationship', 13.74682000, 100.53460000, 0, 0, NOW()),
    (2, '0800000002', 'Maya', 'Lin', 'Maya', '2000-08-22', 'Female', 'UX designer who loves film photography, specialty pour-overs, and Sunday book markets.', 'UX Designer', 'Thammasat University', 'Everyone', 35, 50, 'Long-term relationship', 13.73671700, 100.52318600, 1, 0, NOW() - INTERVAL 30 MINUTE),
    (3, '0800000003', 'Pim', 'Nara', 'Pim', '2002-01-10', 'Female', 'Foodie exploring hidden ramen spots around Ari and Thonglor. Always down for hiking trips.', 'Data Analyst', 'Chulalongkorn University', 'Everyone', 32, 40, 'Something casual', 13.77960000, 100.54460000, 0, 0, NOW() - INTERVAL 4 HOUR),
    (4, '0800000004', 'Ken', 'Sato', 'Ken', '1999-11-05', 'Male', 'Software engineer into bouldering, indie gigs, and cooking Thai-Japanese fusion.', 'Software Engineer', 'Kasetsart University', 'Everyone', 35, 50, 'New friends', 13.73080000, 100.56920000, 0, 0, NOW() - INTERVAL 2 DAY),
    (5, '0800000005', 'Spam', 'Account', 'FakePromo99', '1998-06-12', 'Other', 'Demo flagged account used to test Trust & Safety moderation workflows.', 'Unknown', '', 'Everyone', 50, 100, 'Something casual', 13.75630000, 100.50180000, 0, 0, NOW() - INTERVAL 1 DAY);

INSERT IGNORE INTO `user_photos` (`user_id`, `photo_url`, `is_main`) VALUES
    (1, 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=600&q=80', 1),
    (1, 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=600&q=80', 0),
    (2, 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?w=600&q=80', 1),
    (2, 'https://images.unsplash.com/photo-1517841905240-472988babdf9?w=600&q=80', 0),
    (3, 'https://images.unsplash.com/photo-1524504388940-b1c1722653e1?w=600&q=80', 1),
    (3, 'https://images.unsplash.com/photo-1529626455594-4ff0802cfb7e?w=600&q=80', 0),
    (4, 'https://images.unsplash.com/photo-1506794778202-cad84cf45f1d?w=600&q=80', 1),
    (5, 'https://images.unsplash.com/photo-1511367461989-f85a21fda167?w=600&q=80', 1);

INSERT IGNORE INTO `user_interests` (`user_id`, `interest_name`) VALUES
    (1, 'Coffee'), (1, 'Tech'), (1, 'Travel'), (1, 'Fitness'),
    (2, 'Coffee'), (2, 'Photography'), (2, 'Design'), (2, 'Travel'),
    (3, 'Food'), (3, 'Hiking'), (3, 'Coffee'), (3, 'Music'),
    (4, 'Tech'), (4, 'Cooking'), (4, 'Music'), (4, 'Fitness'),
    (5, 'Gaming'), (5, 'Movies'), (5, 'Fashion');

-- Maya liked Alex (demonstrates "Who Liked You" and mutual match flow)
-- Alex and Ken mutually matched (demonstrates active chat room)
INSERT IGNORE INTO `user_likes` (`user_id`, `target_user_id`, `action`) VALUES
    (2, 1, 'like'),
    (3, 1, 'like'),
    (1, 4, 'like'),
    (4, 1, 'like');

INSERT IGNORE INTO `matches` (`id`, `user1_id`, `user2_id`) VALUES
    (1, 1, 4);

INSERT IGNORE INTO `messages` (`match_id`, `sender_id`, `message`, `msg_type`, `is_read`) VALUES
    (1, 4, 'Hey Alex! Saw you are into coffee and tech too. Favorite cafe around Siam?', 'text', 0);

-- Sample pending Trust & Safety report for /admin.php demonstration
INSERT IGNORE INTO `reports` (`id`, `reporter_id`, `reported_user_id`, `reason`, `details`, `is_resolved`) VALUES
    (1, 2, 5, 'Fake Profile / Spam', 'Account is sending automated promotional links in chat.', 0);
