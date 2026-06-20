-- Run this to update existing database with map-friendly coordinates
USE election_db;

UPDATE regions SET latitude = 1.2864, longitude = 36.8172 WHERE id = 1;
UPDATE regions SET latitude = 4.0500, longitude = 38.5000 WHERE id = 2;
UPDATE regions SET latitude = -2.5000, longitude = 36.5000 WHERE id = 3;
UPDATE regions SET latitude = 0.5000, longitude = 40.2000 WHERE id = 4;
UPDATE regions SET latitude = 0.2000, longitude = 34.1000 WHERE id = 5;

UPDATE polling_stations SET latitude = 1.2920, longitude = 36.8220 WHERE id = 1;
UPDATE polling_stations SET latitude = 4.0550, longitude = 38.5100 WHERE id = 2;
UPDATE polling_stations SET latitude = -2.4950, longitude = 36.5100 WHERE id = 3;

INSERT IGNORE INTO polling_stations (region_id, name, address, latitude, longitude) VALUES
(1, 'Capital West Voting Center', '22 Unity Road, Capital City', 1.2780, 36.7950),
(2, 'North District Hall', '12 Highland St, North City', 4.0380, 38.4850),
(3, 'South Bay Station', '5 Harbor Way, South City', -2.5200, 36.4800),
(4, 'East Regional Center', '90 Sunrise Blvd, East City', 0.5100, 40.2150),
(5, 'West Parliament Hall', '3 Liberty Square, West City', 0.1950, 34.1150);
