```sql
CREATE TABLE Users (
  userID     INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  firstName    VARCHAR(50),
  lastName    VARCHAR(50) NOT NULL,
  userEmail    VARCHAR(50) NOT NULL,
  userPass    VARCHAR(255) NOT NULL,
  userAddress    VARCHAR(150),
  userPhoneNum    VARCHAR(30),
  adminID    INT,
  FOREIGN KEY (adminID) REFERENCES Users(userID) ON DELETE SET NULL
);

CREATE TABLE Movie (
  movieID       INT NOT NULL AUTO_INCREMENT,
  title         VARCHAR(255) NOT NULL,
  movieImg      VARCHAR(255),
  genre         VARCHAR(255),
  summary       TEXT,
  releaseYear   YEAR,
  director      VARCHAR(255),
  movieCast     VARCHAR(500),
  contentRating VARCHAR(10),
  movieTime     VARCHAR(50),
  language      VARCHAR(50),
  trailer       VARCHAR(255),
  userRating    INT,
  PRIMARY KEY (movieID)
);

CREATE TABLE Rental (
  userID    INT,
  movieID    INT,
  rentDate    DATETIME,
  returnDate    DATETIME,
  PRIMARY KEY (userID, movieID),
  FOREIGN KEY (userID) REFERENCES User(userID),
  FOREIGN KEY (movieID) REFERENCES Movie(movieID)
);
```
