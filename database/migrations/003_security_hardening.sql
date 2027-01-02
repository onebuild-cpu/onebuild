-- Migration 003: Enforce UNIQUE index on users.phone
ALTER TABLE `users`
  ADD UNIQUE KEY `uniq_users_phone` (`phone`);