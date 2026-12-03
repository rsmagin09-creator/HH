-- Альтернатива "php artisan migrate": расширение БД вручную (выполнить ПОСЛЕ db-dump.sql)

-- Оценки мероприятий
CREATE TABLE IF NOT EXISTS `event_ratings` (
  `id` int(10) UNSIGNED PRIMARY KEY NOT NULL AUTO_INCREMENT,
  `attendee_id` int(11) NOT NULL,
  `event_id` int(11) NOT NULL,
  `rating` tinyint(3) UNSIGNED NOT NULL,
  `comment` text DEFAULT NULL,
  `rated_at` datetime NOT NULL,
  UNIQUE KEY `event_ratings_attendee_id_event_id_unique` (`attendee_id`, `event_id`),
  CONSTRAINT `event_ratings_attendee_id_foreign` FOREIGN KEY (`attendee_id`) REFERENCES `attendees` (`id`),
  CONSTRAINT `event_ratings_event_id_foreign` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`),
  CONSTRAINT `chk_event_ratings_rating` CHECK (`rating` BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Оценки сессий
CREATE TABLE IF NOT EXISTS `session_ratings` (
  `id` int(10) UNSIGNED PRIMARY KEY NOT NULL AUTO_INCREMENT,
  `attendee_id` int(11) NOT NULL,
  `session_id` int(11) NOT NULL,
  `rating` tinyint(3) UNSIGNED NOT NULL,
  `comment` text DEFAULT NULL,
  `rated_at` datetime NOT NULL,
  UNIQUE KEY `session_ratings_attendee_id_session_id_unique` (`attendee_id`, `session_id`),
  CONSTRAINT `session_ratings_attendee_id_foreign` FOREIGN KEY (`attendee_id`) REFERENCES `attendees` (`id`),
  CONSTRAINT `session_ratings_session_id_foreign` FOREIGN KEY (`session_id`) REFERENCES `sessions` (`id`),
  CONSTRAINT `chk_session_ratings_rating` CHECK (`rating` BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Пароли демо-организаторов (bcrypt): demopass1 / demopass2
UPDATE `organizers` SET `email`='demo1@worldskills.org', `password_hash`='$2y$12$b3Evc/hujrqm2rptAfHRLueCXqLvg2HbPo0odih8AeR.oQuHC4teK' WHERE `id`=1;
UPDATE `organizers` SET `email`='demo2@worldskills.org', `password_hash`='$2y$12$Kn7cCQFC6EcnyxqKNBBgjOFtfXIdZNsXfFbsnXkMnRxnBTlC9Ab1y' WHERE `id`=2;
