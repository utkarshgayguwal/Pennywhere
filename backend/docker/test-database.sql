-- For the tests, which wipe it on each run. MySQL runs this once, when its own storage is still empty.
CREATE DATABASE expense_tracker_test;
GRANT ALL ON `expense\_tracker\_test%`.* TO 'pennywhere'@'%';
