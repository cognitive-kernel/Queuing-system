# MVC boundaries

The front controller delegates route resolution and request guards to Queue\\Http. Page scripts are transitional controllers; views render prepared data. Identity and administration SQL reside in repositories. ReportPeriod is a domain value object. Legacy procedural booking and scheduling services remain migration candidates; the application is not yet a fully class-based MVC implementation.
