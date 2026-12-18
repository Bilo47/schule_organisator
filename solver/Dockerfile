# Baut den Solver-Dienst und startet ihn auf Port 8090.
FROM eclipse-temurin:21-jdk AS build
WORKDIR /app
COPY .mvn .mvn
COPY mvnw pom.xml ./
RUN ./mvnw -B -q dependency:go-offline
COPY src src
RUN ./mvnw -B -q -DskipTests package

FROM eclipse-temurin:21-jre
WORKDIR /app
COPY --from=build /app/target/solver-*.jar solver.jar
EXPOSE 8090
USER 1000
ENTRYPOINT ["java", "-jar", "solver.jar"]
