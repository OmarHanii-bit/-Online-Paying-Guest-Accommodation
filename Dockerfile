# syntax=docker/dockerfile:1

# ---- Build stage ----------------------------------------------------------
FROM maven:3.9-eclipse-temurin-21 AS build
WORKDIR /workspace

# Resolve dependencies first so source changes do not invalidate the cache.
COPY pom.xml .
RUN mvn -B -q dependency:go-offline

COPY src ./src
RUN mvn -B -q clean package -DskipTests

# ---- Runtime stage --------------------------------------------------------
FROM eclipse-temurin:21-jre-jammy
WORKDIR /app

RUN groupadd --system opga \
    && useradd --system --gid opga --home-dir /app --shell /usr/sbin/nologin opga \
    && mkdir -p /app/uploads \
    && chown -R opga:opga /app

COPY --from=build --chown=opga:opga /workspace/target/opga.jar /app/opga.jar

ENV UPLOAD_DIR=/app/uploads \
    PORT=8080 \
    SECURE_COOKIES=true \
    THYMELEAF_CACHE=true \
    JAVA_TOOL_OPTIONS="-XX:+UseSerialGC -XX:MaxRAMPercentage=75 -XX:MinHeapFreeRatio=10 -XX:MaxHeapFreeRatio=20"

USER opga
EXPOSE 8080

VOLUME ["/app/uploads"]

ENTRYPOINT ["java", "-jar", "/app/opga.jar"]
