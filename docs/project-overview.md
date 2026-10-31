# Project Overview — Online Paying Guest Accommodation

## 1. Project idea

Finding a reasonably priced room near a new workplace or place of study can be difficult for people unfamiliar with the area. This project proposes a web-based paying-guest accommodation system that helps students and workers discover longer-term rooms near a preferred location. It also gives accommodation owners a straightforward way to publish details and connect with potential tenants.

## 2. Main functionalities

Visitors can search available listings by area, price range and currency (EGP, EUR, or USD), and room type, then open a listing to review its description, address, price, photos, and public ratings for the accommodation and owner. Demo ratings are labeled separately from community ratings. Each listing uses one currency, and the prototype does not convert between currencies. Users can register and log in to manage their profile, publish or edit accommodation listings, set their listings to available, reserved, or rented, or remove their posts. Status is controlled by the owner; the prototype does not process reservations. A registered seeker can express interest in an available room; after doing so, the seeker can view the owner’s contact details and submit or update a rating. Owners can review interested users and contact them. Administrators can review system counts, moderate user accounts, and remove listings.

## 3. Similar applications and differentiation

The project is differentiated from the broad services identified in the proposal by focusing on local paying-guest rooms and longer-term accommodation for students and workers. SpareRoom is associated with shared-home room searches, particularly in the UK; Airbnb is commonly associated with short stays and travel; and OLX / Property Finder provide general classifieds or property listings. These comparisons describe overall purpose rather than claiming a technical feature-by-feature advantage.

## 4. Development platform

The implementation uses object-oriented PHP 8 with an MVC structure. MySQL stores accounts, accommodation listings, photo references, and interest records. HTML5, CSS3, Bootstrap 5, and JavaScript provide responsive pages, forms, listing cards, and modest front-end interactions. XAMPP is the intended local development environment, Visual Studio Code is the suggested editor, Git/GitHub supports version control, and draw.io or StarUML can be used to prepare diagrams. Security and data integrity are supported through password hashing, server-side validation, protected state-changing forms, role/ownership checks, and relational constraints.
