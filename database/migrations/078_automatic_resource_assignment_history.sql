-- M04/M06: allow automatic resource selection to be recorded in assignment history.
ALTER TABLE booking_resource_assignment_history
 MODIFY COLUMN selection_method ENUM('manual','automatic') NOT NULL DEFAULT 'manual';
