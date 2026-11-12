
pipeline {
    agent any

    options {
        timestamps()
        disableConcurrentBuilds()
    }

    environment {
        FRONTEND_IMAGE = 'mahmoudxdd/devsecops:frontend'
        BACKEND_IMAGE  = 'mahmoudxdd/devsecops:backend'
    }

    stages {

        stage('Checkout') {
            steps {
                checkout scm
            }
        }

        stage('Verify Project') {
            steps {
                sh '''
                    set -eu

                    echo "Checking repository structure..."
                    ls -la

                    test -f backend/composer.json
                    test -f frontend/package.json
                    test -f frontend/Dockerfile
                    test -f backend/Dockerfile

                    echo "Project structure verified."
                '''
            }
        }

        stage('Docker Check') {
            steps {
                sh '''
                    set -eu

                    docker version
                    docker compose version
                    docker info
                '''
            }
        }



        stage('Security - Secrets (Gitleaks)') {
            steps {
                sh '''
                    set -eu

                    mkdir -p security-reports

                    CID=$(docker create \
                    -w /repo \
                    ghcr.io/gitleaks/gitleaks:latest \
                    git . \
                    --redact \
                    --report-format json \
                    --report-path /tmp/gitleaks-report.json \
                    --exit-code 1)

                    trap 'docker rm -f "$CID" >/dev/null 2>&1 || true' EXIT

                    docker cp "$WORKSPACE/." "$CID:/repo"

                    echo "Scanning Git history..."

                    docker start -a "$CID" || true

                    EXIT_CODE=$(docker inspect \
                    -f '{{.State.ExitCode}}' "$CID")

                    docker cp \
                    "$CID:/tmp/gitleaks-report.json" \
                    security-reports/gitleaks-report.json

                    echo "Gitleaks exit code: $EXIT_CODE"

                    if [ "$EXIT_CODE" -ne 0 ]; then
                        echo "Gitleaks detected potential secrets or encountered an error."
                        exit 1
                    fi
                '''
            }
        }



        stage('Security - SonarQube Analysis') {
            steps {
                script {
                    def scannerHome = tool 'SonarScanner'

                    withSonarQubeEnv('SonarQube') {
                        withEnv(["SCANNER_HOME=${scannerHome}"]) {
                            sh '''
                                "$SCANNER_HOME/bin/sonar-scanner" \
                                  -Dsonar.projectKey=Bridge-App \
                                  -Dsonar.projectName=BridgeApp \
                                  -Dsonar.sources=frontend/src,backend/src \
                                  -Dsonar.sourceEncoding=UTF-8 \
                                  '-Dsonar.exclusions=**/node_modules/**,**/vendor/**,**/dist/**,**/var/**'
                            '''
                        }
                    }
                }
            }
        }
        stage('Security - SonarQube Quality Gate') {
            steps {
                timeout(time: 10, unit: 'MINUTES') {
                    waitForQualityGate abortPipeline: true
                }
            }
        }

        stage('Build Frontend Image') {
            steps {
                sh '''
                    set -eu

                    echo "Building Angular frontend..."

                    docker build \
                      -t "$FRONTEND_IMAGE" \
                      -f frontend/Dockerfile \
                      ./frontend

                    echo "Frontend image built successfully."
                '''
            }
        }

        stage('Build Backend Image') {
            steps {
                sh '''
                    set -eu

                    echo "Building Symfony backend..."

                    docker build \
                      -t "$BACKEND_IMAGE" \
                      -f backend/Dockerfile \
                      ./backend

                    echo "Backend image built successfully."
                '''
            }
        }


pipeline {
    agent any

    options {
        timestamps()
        disableConcurrentBuilds()
    }

    environment {
        FRONTEND_IMAGE = 'mahmoudxdd/devsecops:frontend'
        BACKEND_IMAGE  = 'mahmoudxdd/devsecops:backend'
    }

    stages {

        stage('Checkout') {
            steps {
                checkout scm
            }
        }

        stage('Verify Project') {
            steps {
                sh '''
                    set -eu

                    echo "Checking repository structure..."
                    ls -la

                    test -f backend/composer.json
                    test -f frontend/package.json
                    test -f frontend/Dockerfile
                    test -f backend/Dockerfile

                    echo "Project structure verified."
                '''
            }
        }

        stage('Docker Check') {
            steps {
                sh '''
                    set -eu

                    docker version
                    docker compose version
                    docker info
                '''
            }
        }



        stage('Security - Secrets (Gitleaks)') {
            steps {
                sh '''
                    set -eu

                    mkdir -p security-reports

                    CID=$(docker create \
                    -w /repo \
                    ghcr.io/gitleaks/gitleaks:latest \
                    git . \
                    --redact \
                    --report-format json \
                    --report-path /tmp/gitleaks-report.json \
                    --exit-code 1)

                    trap 'docker rm -f "$CID" >/dev/null 2>&1 || true' EXIT

                    docker cp "$WORKSPACE/." "$CID:/repo"

                    echo "Scanning Git history..."

                    docker start -a "$CID" || true

                    EXIT_CODE=$(docker inspect \
                    -f '{{.State.ExitCode}}' "$CID")

                    docker cp \
                    "$CID:/tmp/gitleaks-report.json" \
                    security-reports/gitleaks-report.json

                    echo "Gitleaks exit code: $EXIT_CODE"

                    if [ "$EXIT_CODE" -ne 0 ]; then
                        echo "Gitleaks detected potential secrets or encountered an error."
                        exit 1
                    fi
                '''
            }
        }



        stage('Security - SonarQube Analysis') {
            steps {
                script {
                    def scannerHome = tool 'SonarScanner'

                    withSonarQubeEnv('SonarQube') {
                        withEnv(["SCANNER_HOME=${scannerHome}"]) {
                            sh '''
                                "$SCANNER_HOME/bin/sonar-scanner" \
                                  -Dsonar.projectKey=Bridge-App \
                                  -Dsonar.projectName=BridgeApp \
                                  -Dsonar.sources=frontend/src,backend/src \
                                  -Dsonar.sourceEncoding=UTF-8 \
                                  '-Dsonar.exclusions=**/node_modules/**,**/vendor/**,**/dist/**,**/var/**'
                            '''
                        }
                    }
                }
            }
        }
        stage('Security - SonarQube Quality Gate') {
            steps {
                timeout(time: 10, unit: 'MINUTES') {
                    waitForQualityGate abortPipeline: true
                }
            }
        }

        stage('Build Frontend Image') {
            steps {
                sh '''
                    set -eu

                    echo "Building Angular frontend..."

                    docker build \
                      -t "$FRONTEND_IMAGE" \
                      -f frontend/Dockerfile \
                      ./frontend

                    echo "Frontend image built successfully."
                '''
            }
        }

        stage('Build Backend Image') {
            steps {
                sh '''
                    set -eu

                    echo "Building Symfony backend..."

                    docker build \
                      -t "$BACKEND_IMAGE" \
                      -f backend/Dockerfile \
                      ./backend

                    echo "Backend image built successfully."
                '''
            }
        }


        stage('Security - Trivy Image Scan') {
            steps {
                sh '''
                    set -eu

                    echo "Scanning Angular frontend..."

                    docker run --rm \
                    -v /var/run/docker.sock:/var/run/docker.sock \
                    -v trivy-cache:/root/.cache/trivy \
                    aquasec/trivy:latest image \
                    --scanners vuln \
                    --skip-db-update \
                    --skip-java-db-update \
                    --severity HIGH,CRITICAL \
                    --exit-code 0 \
                    "$FRONTEND_IMAGE"

                    echo "Scanning Symfony backend..."

                    docker run --rm \
                    -v /var/run/docker.sock:/var/run/docker.sock \
                    -v trivy-cache:/root/.cache/trivy \
                    aquasec/trivy:latest image \
                    --scanners vuln \
                    --skip-db-update \
                    --skip-java-db-update \
                    --severity HIGH,CRITICAL \
                    --exit-code 0 \
                    "$BACKEND_IMAGE"

                    echo "Trivy scans completed."
                '''
            }
        }



        stage('Security - Kubernetes Config Scan') {
            steps {
                sh '''
                    set -eu

                    echo "Scanning Kubernetes manifests..."

                    docker volume create trivy-cache

                    docker run --rm \
                    -v /home/vagrant/devsecops/kubernetes:/workspace:ro \
                    -v trivy-cache:/root/.cache/trivy \
                    aquasec/trivy:latest config /workspace \
                    --severity HIGH,CRITICAL \
                    --exit-code 0

                    echo "Kubernetes scan completed."
                '''
            }
        }




        stage('OWASP ZAP Scan') {
            steps {
                sh '''
                    set -eu

                    echo "Starting OWASP ZAP scan..."

                    mkdir -p zap-reports

                    docker volume create zap-reports-volume

                    # Run ZAP and generate the report
                    docker run --name zap-scan \
                        --network host \
                        --user 0:0 \
                        -v zap-reports-volume:/zap/wrk:rw \
                        ghcr.io/zaproxy/zaproxy:stable \
                        zap-baseline.py \
                        -t http://192.168.56.10:8000 \
                        -r zap-report.html \
                        -I || echo "ZAP returned a non-zero exit code"

                    # Copy the report into Jenkins workspace
                    docker cp \
                        zap-scan:/zap/wrk/zap-report.html \
                        zap-reports/zap-report.html

                    # Remove temporary container
                    docker rm -f zap-scan

                    echo "OWASP ZAP scan completed."
                    ls -lh zap-reports/
                '''
            }

            post {
                always {
                    archiveArtifacts artifacts: 'zap-reports/*.html',
                                    allowEmptyArchive: true
                }
            }
        }





        stage('Push Docker Images') {
            steps {
                withCredentials([
                    usernamePassword(
                        credentialsId: '77ce3acd-af6b-4d0c-9d12-bded994559ca',
                        usernameVariable: 'DOCKER_USER',
                        passwordVariable: 'DOCKER_TOKEN'
                    )
                ]) {
                    sh '''
                        set -eu

                        echo "Logging into Docker Hub..."

                        echo "$DOCKER_TOKEN" | docker login \
                          -u "$DOCKER_USER" \
                          --password-stdin

                        echo "Pushing frontend image..."
                        docker push "$FRONTEND_IMAGE"

                        echo "Pushing backend image..."
                        docker push "$BACKEND_IMAGE"

                        docker logout

                        echo "Docker images published successfully."
                    '''
                }
            }
        }
    }

    post {
        success {
            echo 'Pipeline completed successfully.'
            echo 'Security checks passed and Docker images published.'
        }

        failure {
            echo 'Pipeline failed. Check Jenkins console output.'
        }

        always {
            echo 'Pipeline execution finished.'
        }
    }
}


        stage('Security - Kubernetes Config Scan') {
            steps {
                sh '''
                    set -eu

                    echo "Scanning Kubernetes manifests..."

                    docker run --rm \
                        -v /home/vagrant/devsecops/kubernetes:/workspace:ro \
                        aquasec/trivy:latest \
                        config /workspace \
                        --severity HIGH,CRITICAL \
                        --exit-code 0

                    echo "Kubernetes manifests security scan completed."
                '''
            }
        }



        stage('OWASP ZAP Scan') {
            steps {
                sh '''
                    set -eu

                    echo "Starting OWASP ZAP scan..."

                    mkdir -p zap-reports

                    docker volume create zap-reports-volume

                    # Run ZAP and generate the report
                    docker run --name zap-scan \
                        --network host \
                        --user 0:0 \
                        -v zap-reports-volume:/zap/wrk:rw \
                        ghcr.io/zaproxy/zaproxy:stable \
                        zap-baseline.py \
                        -t http://192.168.56.10:8000 \
                        -r zap-report.html \
                        -I || echo "ZAP returned a non-zero exit code"

                    # Copy the report into Jenkins workspace
                    docker cp \
                        zap-scan:/zap/wrk/zap-report.html \
                        zap-reports/zap-report.html

                    # Remove temporary container
                    docker rm -f zap-scan

                    echo "OWASP ZAP scan completed."
                    ls -lh zap-reports/
                '''
            }

            post {
                always {
                    archiveArtifacts artifacts: 'zap-reports/*.html',
                                    allowEmptyArchive: true
                }
            }
        }





        stage('Push Docker Images') {
            steps {
                withCredentials([
                    usernamePassword(
                        credentialsId: '77ce3acd-af6b-4d0c-9d12-bded994559ca',
                        usernameVariable: 'DOCKER_USER',
                        passwordVariable: 'DOCKER_TOKEN'
                    )
                ]) {
                    sh '''
                        set -eu

                        echo "Logging into Docker Hub..."

                        echo "$DOCKER_TOKEN" | docker login \
                          -u "$DOCKER_USER" \
                          --password-stdin

                        echo "Pushing frontend image..."
                        docker push "$FRONTEND_IMAGE"

                        echo "Pushing backend image..."
                        docker push "$BACKEND_IMAGE"

                        docker logout

                        echo "Docker images published successfully."
                    '''
                }
            }
        }
    }

    post {
        success {
            echo 'Pipeline completed successfully.'
            echo 'Security checks passed and Docker images published.'
        }

        failure {
            echo 'Pipeline failed. Check Jenkins console output.'
        }

        always {
            echo 'Pipeline execution finished.'
        }
    }
}
