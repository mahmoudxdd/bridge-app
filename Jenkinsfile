pipeline {
    agent any

    options {
        timestamps()
        disableConcurrentBuilds()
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
                    echo "Checking repository..."
                    ls -la

                    test -f backend/composer.json
                    test -f frontend/package.json
                '''
            }
        }

        stage('Docker Check') {
            steps {
                sh '''
                    docker version
                    docker compose version
                '''
            }
        }

        stage('Security - Secrets') {
            steps {
                sh '''
                    docker run --rm \
                      -v "$WORKSPACE:/repo:ro" \
                      ghcr.io/gitleaks/gitleaks:latest \
                      git /repo \
                      --redact \
                      --exit-code 1
                '''
            }
        }

        stage('Security - SAST') {
            steps {
                sh '''
                    docker run --rm \
                      -v "$WORKSPACE:/src:ro" \
                      semgrep/semgrep:latest \
                      semgrep scan \
                      --config p/owasp-top-ten \
                      --error /src
                '''
            }
        }
    }

    post {
        success {
            echo 'Pipeline completed successfully.'
        }

        failure {
            echo 'Pipeline failed. Check security reports.'
        }
    }
}
