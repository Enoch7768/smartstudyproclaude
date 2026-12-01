CREATE INDEX ix_enrollments_order_item ON enrollments (order_item_id);
CREATE INDEX ix_lesson_progress_enrollment ON lesson_progress (enrollment_id, lesson_id);
CREATE INDEX ix_pages_status ON pages (status);
