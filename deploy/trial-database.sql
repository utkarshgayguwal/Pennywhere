-- A release tries its changes here first, on empty tables. MySQL runs this once, when its own storage is still empty.
CREATE DATABASE pennywhere_trial;
GRANT ALL ON `pennywhere\_trial`.* TO 'pennywhere'@'%';
